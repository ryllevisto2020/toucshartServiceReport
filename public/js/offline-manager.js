// ================================================================
// PROFESSIONAL OFFLINE MANAGER CLASS - FIXED
// ================================================================
class OfflineManager {
  constructor() {
    this.db = null;
    this.isOnline = navigator.onLine;
    this.pendingSyncCount = 0;
    this.isSyncing = false;
    this.MAX_RETRIES = 5;
    this.RETRY_DELAY = 3000; // 3 seconds
    this.init();
  }

  async init() {
    console.log('[OfflineManager] Initializing...');
    try {
      await this.initDB();
      await this.updatePendingCount();
      this.createNotificationUI();
      this.updateOnlineStatus();
      
      window.addEventListener('online', () => this.onOnline());
      window.addEventListener('offline', () => this.onOffline());
      
      setTimeout(() => this.checkForPendingSyncs(), 3000);
      console.log('[OfflineManager] Initialized successfully');
    } catch (error) {
      console.error('[OfflineManager] Initialization failed:', error);
      this.showToast('Offline Manager Error', 'Failed to initialize offline storage', 'error', 5000);
    }
  }

  async initDB() {
    return new Promise((resolve, reject) => {
      const request = indexedDB.open('ServiceReportDB', 4);
      request.onerror = () => reject(request.error);
      request.onsuccess = () => {
        this.db = request.result;
        this.db.onerror = (event) => console.error('[OfflineManager] Database error:', event.target.error);
        resolve(this.db);
      };
      request.onupgradeneeded = (event) => {
        const db = event.target.result;
        const oldVersion = event.oldVersion;

        if (!db.objectStoreNames.contains('serviceRecords')) {
          const store = db.createObjectStore('serviceRecords', { keyPath: 'tempId' });
          store.createIndex('syncStatus', 'syncStatus', { unique: false });
          store.createIndex('machineId', 'machine_id', { unique: false });
          store.createIndex('savedAt', 'savedAt', { unique: false });
        }

        if (!db.objectStoreNames.contains('imageChunks')) {
          db.createObjectStore('imageChunks', { keyPath: 'id', autoIncrement: true });
        }
      };
    });
  }

  onOnline() {
    this.isOnline = true;
    this.updateOnlineStatus();
    console.log('[OfflineManager] Back online!');
    this.showToast('Back Online', 'Syncing your data...', 'info', 3000);
    
    setTimeout(() => {
      if (this.pendingSyncCount > 0) {
        this.syncPendingRecords();
      }
    }, 2000);
  }

  onOffline() {
    this.isOnline = false;
    this.updateOnlineStatus();
    console.log('[OfflineManager] Went offline');
    
    if (this.pendingSyncCount > 0) {
      this.showToast('Offline Mode', `${this.pendingSyncCount} report(s) pending sync`, 'warning', 4000);
    }
  }

  updateOnlineStatus() {
    const indicator = document.querySelector('.offline-status-indicator');
    if (!indicator) return;

    indicator.classList.remove('online', 'offline', 'syncing');
    
    if (this.isSyncing) {
      indicator.classList.add('syncing');
      indicator.querySelector('.status-text').textContent = 'Syncing...';
    } else if (this.isOnline) {
      indicator.classList.add('online');
      indicator.querySelector('.status-text').textContent = this.pendingSyncCount > 0 ? `${this.pendingSyncCount} pending` : 'Online';
    } else {
      indicator.classList.add('offline');
      indicator.querySelector('.status-text').textContent = this.pendingSyncCount > 0 ? `${this.pendingSyncCount} pending` : 'Offline';
    }
  }

  createNotificationUI() {
    const existing = document.getElementById('offline-manager-ui');
    if (existing) existing.remove();

    const container = document.createElement('div');
    container.id = 'offline-manager-ui';
    container.className = 'offline-manager';
    container.innerHTML = `
      <div class="offline-status-indicator">
        <div class="status-dot"></div>
        <span class="status-text">${this.isOnline ? 'Online' : 'Offline'}</span>
        <span class="sync-indicator hidden">⟳</span>
        <span class="pending-badge" style="display: none;">0</span>
      </div>
      <div class="offline-panel hidden">
        <div class="panel-header">
          <h3>📋 Pending Uploads</h3>
          <button class="panel-close">×</button>
        </div>
        <div class="panel-content">
          <div class="pending-list"></div>
          <div class="panel-actions">
            <button class="btn-sync-now">🔄 Sync Now</button>
            <button class="btn-clear-all">🗑️ Clear All</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(container);

    container.querySelector('.offline-status-indicator').addEventListener('click', () => this.togglePanel());
    container.querySelector('.panel-close').addEventListener('click', () => this.togglePanel());
    container.querySelector('.btn-sync-now').addEventListener('click', () => this.syncPendingRecords());
    container.querySelector('.btn-clear-all').addEventListener('click', () => this.confirmClearAll());

    this.addStyles();
  }

  addStyles() {
    const style = document.createElement('style');
    style.textContent = `
      .offline-manager {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      }

      .offline-status-indicator {
        background: white;
        border-radius: 50px;
        padding: 10px 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 140px;
      }

      .offline-status-indicator:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.2);
      }

      .status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: 10px;
        transition: all 0.3s ease;
      }

      .status-text {
        font-weight: 600;
        font-size: 14px;
        flex-grow: 1;
        text-align: center;
      }

      .sync-indicator {
        font-size: 14px;
        margin-left: 8px;
        animation: spin 1s linear infinite;
      }

      .sync-indicator.hidden {
        display: none;
      }

      .pending-badge {
        background: #ef4444;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: bold;
        margin-left: 8px;
      }

      .online .status-dot {
        background: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
      }

      .online .status-text {
        color: #10b981;
      }

      .offline .status-dot {
        background: #ef4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
        animation: pulse 2s infinite;
      }

      .offline .status-text {
        color: #ef4444;
      }

      .syncing .status-dot {
        background: #f59e0b;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        animation: pulse 1s infinite;
      }

      .syncing .status-text {
        color: #f59e0b;
      }

      .offline-panel {
        position: absolute;
        bottom: 70px;
        right: 0;
        width: 400px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.2);
        overflow: hidden;
        animation: slideUp 0.3s ease;
        max-height: 500px;
        display: flex;
        flex-direction: column;
      }

      .offline-panel.hidden {
        display: none;
      }

      .panel-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
      }

      .panel-header h3 {
        margin: 0;
        font-size: 16px;
      }

      .panel-close {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        padding: 0;
      }

      .panel-content {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
      }

      .pending-list {
        flex-grow: 1;
        overflow-y: auto;
        margin-bottom: 20px;
      }

      .pending-item {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 10px;
      }

      .pending-item-title {
        font-weight: 600;
        color: #374151;
        font-size: 14px;
      }

      .pending-item-date {
        font-size: 12px;
        color: #9ca3af;
      }

      .pending-item-details {
        font-size: 12px;
        color: #6b7280;
        margin-top: 6px;
      }

      .pending-item-status {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 6px;
      }

      .status-pending {
        background: #fef3c7;
        color: #92400e;
      }

      .status-syncing {
        background: #dbeafe;
        color: #1e40af;
      }

      .status-failed {
        background: #fee2e2;
        color: #991b1b;
      }

      .panel-actions {
        display: flex;
        gap: 10px;
      }

      .panel-actions button {
        flex: 1;
        padding: 10px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
      }

      .btn-sync-now {
        background: #3b82f6;
        color: white;
      }

      .btn-sync-now:hover:not(:disabled) {
        background: #2563eb;
      }

      .btn-sync-now:disabled {
        opacity: 0.5;
        cursor: not-allowed;
      }

      .btn-clear-all {
        background: #f3f4f6;
        color: #374151;
      }

      .btn-clear-all:hover {
        background: #e5e7eb;
      }

      @keyframes spin {
        to { transform: rotate(360deg); }
      }

      @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
      }

      @keyframes slideUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
      }
    `;
    document.head.appendChild(style);
  }

  async updatePendingCount() {
    try {
      const pending = await this.getPendingRecords();
      this.pendingSyncCount = pending.length;
      this.updatePendingBadge();
    } catch (error) {
      console.error('[OfflineManager] Failed to update pending count:', error);
    }
  }

  updatePendingBadge() {
    const indicator = document.querySelector('.offline-status-indicator');
    let badge = indicator.querySelector('.pending-badge');
    
    if (this.pendingSyncCount > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'pending-badge';
        indicator.appendChild(badge);
      }
      badge.textContent = this.pendingSyncCount;
      badge.style.display = 'flex';
    } else if (badge) {
      badge.style.display = 'none';
    }
  }

  async updatePendingList() {
    const listContainer = document.querySelector('.pending-list');
    const pending = await this.getPendingRecords();
    
    if (pending.length === 0) {
      listContainer.innerHTML = '<div style="text-align: center; padding: 20px; color: #9ca3af;">All synced! ✓</div>';
      return;
    }

    listContainer.innerHTML = pending.map(record => `
      <div class="pending-item">
        <div class="pending-item-title">Machine #${record.machine_id}</div>
        <div class="pending-item-date">${new Date(record.savedAt).toLocaleDateString()}</div>
        <div class="pending-item-details">${record.service_type?.join(', ') || 'No type'}</div>
        <span class="pending-item-status ${record.syncStatus === 'pending' ? 'status-pending' : record.syncStatus === 'syncing' ? 'status-syncing' : 'status-failed'}">
          ${record.syncStatus} ${record.retryCount > 0 ? `(Retry ${record.retryCount}/${this.MAX_RETRIES})` : ''}
        </span>
      </div>
    `).join('');
  }

  togglePanel() {
    const panel = document.querySelector('.offline-panel');
    panel.classList.toggle('hidden');
    if (!panel.classList.contains('hidden')) {
      this.updatePendingList();
    }
  }

  async saveServiceRecord(recordData) {
    if (!this.db) throw new Error('Database not initialized');

    const tempId = 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    const record = {
      tempId,
      ...recordData,
      syncStatus: 'pending',
      savedAt: new Date().toISOString(),
      syncedAt: null,
      retryCount: 0,
      lastError: null,
      attemptCount: 0
    };

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction('serviceRecords', 'readwrite');
      const store = tx.objectStore('serviceRecords');
      const request = store.add(record);

      request.onerror = () => reject(request.error);
      request.onsuccess = () => {
        this.pendingSyncCount++;
        this.updatePendingBadge();
        this.updateOnlineStatus();
        resolve(record);
      };
    });
  }

  async getPendingRecords() {
    if (!this.db) return [];
    return new Promise((resolve, reject) => {
      const tx = this.db.transaction('serviceRecords', 'readonly');
      const store = tx.objectStore('serviceRecords');
      const request = store.getAll();
      
      request.onerror = () => reject(request.error);
      request.onsuccess = () => {
        const all = request.result;
        const pending = all.filter(r => r.syncStatus !== 'synced');
        resolve(pending);
      };
    });
  }

  async syncPendingRecords() {
    if (!this.isOnline) {
      this.showToast('Offline', 'Cannot sync while offline.', 'warning', 3000);
      return;
    }

    if (this.isSyncing) {
      this.showToast('Already Syncing', 'A sync is already in progress.', 'info', 2000);
      return;
    }

    const pending = await this.getPendingRecords();
    if (pending.length === 0) {
      this.showToast('No Pending Records', 'All reports are synced.', 'info', 2000);
      return;
    }

    this.isSyncing = true;
    this.setSyncingState(true);

    let synced = 0;
    let failed = 0;

    for (const record of pending) {
      try {
        await this.updateRecordStatus(record.tempId, 'syncing');
        await this.syncSingleRecord(record);
        await this.updateRecordStatus(record.tempId, 'synced');
        synced++;
        await this.updatePendingList();
      } catch (error) {
        console.error('[OfflineManager] Sync failed:', error);
        failed++;
        await this.retryRecord(record.tempId, error.message);
      }
    }

    this.isSyncing = false;
    this.setSyncingState(false);
    await this.updatePendingCount();
    this.updateOnlineStatus();

    if (synced > 0 || failed > 0) {
      const msg = `${synced} synced. ${failed > 0 ? `${failed} retry.` : ''}`;
      this.showToast('Sync Complete', msg, failed > 0 ? 'warning' : 'success', 4000);
    }
  }

  async syncSingleRecord(record) {
    // Upload images sequentially with chunked approach
    const imageUrls = {
      before: [],
      after: [],
      service: [],
      calibration: []
    };

    if (record.before_images?.length) {
      imageUrls.before = await this.uploadImagesChunked(record.before_images, 'before', record.machine_id);
    }
    if (record.after_images?.length) {
      imageUrls.after = await this.uploadImagesChunked(record.after_images, 'after', record.machine_id);
    }
    if (record.service_images?.length) {
      imageUrls.service = await this.uploadImagesChunked(record.service_images, 'service', record.machine_id);
    }
    if (record.calibration_images?.length) {
      imageUrls.calibration = await this.uploadImagesChunked(record.calibration_images, 'calibration', record.machine_id);
    }

    // Submit form with image URLs
    await this.submitRecord(record, imageUrls);
  }

  async uploadImagesChunked(images, category, machineId) {
    const uploaded = [];

    for (const image of images) {
      try {
        const path = await this.uploadSingleImageBase64(image, category, machineId);
        uploaded.push(path);
        // Add delay between uploads to avoid overwhelming server
        await new Promise(resolve => setTimeout(resolve, 200));
      } catch (error) {
        console.error(`[OfflineManager] Failed to upload ${category} image:`, error);
        throw new Error(`Failed to upload ${category} image`);
      }
    }

    return uploaded;
  }

  async uploadSingleImageBase64(base64Image, category, machineId) {
    try {
      const response = await fetch('/service-report/upload-base64-image', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          image: base64Image,
          category: category,
          machine_id: machineId,
          filename: `${category}_${machineId}_${Date.now()}.jpg`
        })
      });

      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      
      const result = await response.json();
      if (!result.success) throw new Error(result.message || 'Upload failed');
      
      return result.path;
    } catch (error) {
      console.error('[OfflineManager] Image upload error:', error);
      throw error;
    }
  }

  async submitRecord(record, imageUrls) {
    const formData = new FormData();
    
    // Add basic fields
    formData.append('machine_id', record.machine_id);
    formData.append('identification', record.identification);
    formData.append('root_cause', record.root_cause);
    formData.append('action_taken', record.action_taken);
    formData.append('equipment_status', record.equipment_status);
    formData.append('recommendations', record.recommendations || '');
    formData.append('approved_by', record.approved_by);
    formData.append('service_engineer', record.service_engineer);
    formData.append('service_engineer_department', record.service_engineer_department || 'Engineering');
    formData.append('medtech_signature', record.medtech_signature);
    formData.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

    // Add service types
    if (Array.isArray(record.service_type)) {
      record.service_type.forEach((type, i) => {
        if (type) formData.append(`service_type[${i}]`, type);
      });
    }

    // Add parts
    if (Array.isArray(record.qty)) {
      record.qty.forEach((qty, i) => {
        if (qty) {
          formData.append(`qty[${i}]`, qty);
          formData.append(`particulars[${i}]`, record.particulars?.[i] || '');
          formData.append(`si_dr_no[${i}]`, record.si_dr_no?.[i] || '');
        }
      });
    }

    // Add image URLs as JSON string
    formData.append('image_urls', JSON.stringify(imageUrls));

    const response = await fetch(`/service-report/${record.machine_id}/complete`, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    });

    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    
    const result = await response.json();
    if (!result.success) throw new Error(result.message || 'Submission failed');
    
    return result;
  }

  setSyncingState(isSyncing) {
    const indicator = document.querySelector('.offline-status-indicator');
    const syncIndicator = indicator.querySelector('.sync-indicator');
    const syncBtn = document.querySelector('.btn-sync-now');

    if (isSyncing) {
      indicator.classList.remove('online', 'offline');
      indicator.classList.add('syncing');
      syncIndicator.classList.remove('hidden');
      if (syncBtn) syncBtn.disabled = true;
    } else {
      this.updateOnlineStatus();
      syncIndicator.classList.add('hidden');
      if (syncBtn) syncBtn.disabled = false;
    }
  }

  async updateRecordStatus(tempId, status) {
    if (!this.db) return;

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction('serviceRecords', 'readwrite');
      const store = tx.objectStore('serviceRecords');
      const getRequest = store.get(tempId);

      getRequest.onsuccess = () => {
        const record = getRequest.result;
        if (record) {
          record.syncStatus = status;
          record.syncedAt = status === 'synced' ? new Date().toISOString() : null;
          record.lastError = null;
          
          const updateRequest = store.put(record);
          updateRequest.onsuccess = () => resolve();
          updateRequest.onerror = () => reject(updateRequest.error);
        } else {
          resolve();
        }
      };
      getRequest.onerror = () => reject(getRequest.error);
    });
  }

  async retryRecord(tempId, errorMessage) {
    if (!this.db) return;

    return new Promise((resolve, reject) => {
      const tx = this.db.transaction('serviceRecords', 'readwrite');
      const store = tx.objectStore('serviceRecords');
      const getRequest = store.get(tempId);

      getRequest.onsuccess = () => {
        const record = getRequest.result;
        if (record) {
          record.retryCount = (record.retryCount || 0) + 1;
          record.lastError = errorMessage;
          
          if (record.retryCount >= this.MAX_RETRIES) {
            record.syncStatus = 'failed';
          } else {
            record.syncStatus = 'pending';
          }

          const updateRequest = store.put(record);
          updateRequest.onsuccess = () => resolve();
          updateRequest.onerror = () => reject(updateRequest.error);
        } else {
          resolve();
        }
      };
      getRequest.onerror = () => reject(getRequest.error);
    });
  }

  async checkForPendingSyncs() {
    if (!this.isOnline || this.isSyncing) return;
    const pending = await this.getPendingRecords();
    if (pending.length > 0 && !this.isSyncing) {
      this.syncPendingRecords();
    }
  }

  showToast(title, message, type = 'info', duration = 3000) {
    let container = document.getElementById('offline-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'offline-toast-container';
      container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 10000;';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const bgColor = type === 'success' ? '#10b981' : type === 'warning' ? '#f59e0b' : type === 'error' ? '#ef4444' : '#3b82f6';
    
    toast.style.cssText = `
      background: ${bgColor};
      color: white;
      padding: 16px;
      margin-bottom: 10px;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      animation: slideIn 0.3s ease-out;
    `;
    
    toast.innerHTML = `<strong>${title}</strong><br>${message}`;
    container.appendChild(toast);

    setTimeout(() => {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, duration);
  }

  async confirmClearAll() {
    const pending = await this.getPendingRecords();
    if (pending.length === 0) {
      this.showToast('No Records', 'Nothing to clear.', 'info', 2000);
      return;
    }

    if (confirm(`Clear ${pending.length} pending records? This cannot be undone.`)) {
      await this.clearAllPendingRecords();
      this.showToast('Cleared', 'All pending records removed.', 'info', 2000);
      this.updatePendingList();
      this.updatePendingCount();
      this.updateOnlineStatus();
    }
  }

  async clearAllPendingRecords() {
    if (!this.db) return;

    const pending = await this.getPendingRecords();
    const tx = this.db.transaction('serviceRecords', 'readwrite');
    const store = tx.objectStore('serviceRecords');
    
    pending.forEach(record => store.delete(record.tempId));
  }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
  if (!window.offlineManager) {
    window.offlineManager = new OfflineManager();
  }
});