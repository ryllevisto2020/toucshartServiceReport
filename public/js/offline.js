/**
 * ================================================================
 * OFFLINE-FIRST SERVICE REPORT SYSTEM
 * Complete offline access with data sync on reconnection
 * ================================================================
 */

class OfflineServiceSystem {
    constructor() {
        this.db = null;
        this.machines = [];
        this.allMachines = [];
        this.filters = {
            status: '',
            location: '',
            search: ''
        };
        this.isOnline = navigator.onLine;
        this.isSyncing = false;
        this.pendingReports = 0;
        this.isOfflineMode = false;
        
        // Pagination settings
        this.itemsPerPage = 12; // Same as Laravel pagination
        this.currentPage = 1;
        this.totalPages = 1;
        
        this.init();
    }

    async init() {
        console.log('[OfflineService] Initializing offline system...');
        try {
            // Initialize IndexedDB
            await this.initDB();
            
            // Load initial data from server (if online)
            if (this.isOnline) {
                await this.syncMachinesFromServer();
                this.isOfflineMode = false;
            } else {
                await this.loadMachinesFromCache();
                this.isOfflineMode = true;
                this.showOfflineNotification();
            }
            
            // Setup event listeners
            this.setupEventListeners();
            
            // Update UI
            await this.updatePendingCount();
            this.updateOnlineStatus();
            
            console.log('[OfflineService] Initialization complete');
        } catch (error) {
            console.error('[OfflineService] Initialization error:', error);
            this.showError('System Error', 'Failed to initialize offline system');
        }
    }

    // ===== DATABASE INITIALIZATION =====
    async initDB() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open('ServiceReportOfflineDB', 2);
            
            request.onerror = () => reject(request.error);
            request.onsuccess = () => {
                this.db = request.result;
                console.log('[OfflineService] Database initialized');
                resolve(this.db);
            };
            
            request.onupgradeneeded = (event) => {
                const db = event.target.result;
                
                // Machines store - cache of all machines
                if (!db.objectStoreNames.contains('machines')) {
                    const machineStore = db.createObjectStore('machines', { keyPath: 'id' });
                    machineStore.createIndex('status', 'status', { unique: false });
                    machineStore.createIndex('client_location', 'client_location', { unique: false });
                    machineStore.createIndex('lastUpdated', 'lastUpdated', { unique: false });
                    console.log('[OfflineService] Machines store created');
                }
                
                // Pending reports store
                if (!db.objectStoreNames.contains('pendingReports')) {
                    const reportsStore = db.createObjectStore('pendingReports', { keyPath: 'tempId' });
                    reportsStore.createIndex('machineId', 'machine_id', { unique: false });
                    reportsStore.createIndex('status', 'syncStatus', { unique: false });
                    reportsStore.createIndex('savedAt', 'savedAt', { unique: false });
                    console.log('[OfflineService] Pending reports store created');
                }
                
                // Metadata store
                if (!db.objectStoreNames.contains('metadata')) {
                    db.createObjectStore('metadata', { keyPath: 'key' });
                    console.log('[OfflineService] Metadata store created');
                }
            };
        });
    }

    // ===== DATA SYNC =====
    async syncMachinesFromServer() {
        try {
            console.log('[OfflineService] Syncing machines from server...');
            
            const response = await fetch('/api/machines/all', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            
            const data = await response.json();
            const machines = data.machines || [];
            
            // Save to cache
            await this.saveMachinesToCache(machines);
            this.machines = machines;
            this.allMachines = machines;
            
            console.log(`[OfflineService] Cached ${machines.length} machines`);
            
            return machines;
        } catch (error) {
            console.error('[OfflineService] Sync error:', error);
            // Fallback to cache
            await this.loadMachinesFromCache();
            throw error;
        }
    }

    async saveMachinesToCache(machines) {
        return new Promise((resolve, reject) => {
            const tx = this.db.transaction('machines', 'readwrite');
            const store = tx.objectStore('machines');
            
            // Clear old data
            store.clear();
            
            // Add new machines
            machines.forEach(machine => {
                store.add({
                    ...machine,
                    lastUpdated: new Date().toISOString()
                });
            });
            
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async loadMachinesFromCache() {
        return new Promise((resolve, reject) => {
            const tx = this.db.transaction('machines', 'readonly');
            const store = tx.objectStore('machines');
            const request = store.getAll();
            
            request.onsuccess = () => {
                this.machines = request.result;
                this.allMachines = request.result;
                console.log(`[OfflineService] Loaded ${this.machines.length} machines from cache`);
                resolve(this.machines);
            };
            request.onerror = () => reject(request.error);
        });
    }

    // ===== EVENT LISTENERS =====
    setupEventListeners() {
        // Online/offline events
        window.addEventListener('online', () => this.onOnline());
        window.addEventListener('offline', () => this.onOffline());
        
        // Listen for form submissions - prevent default behavior in offline mode
        const filterForm = document.querySelector('form[method="GET"]');
        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                if (this.isOfflineMode) {
                    e.preventDefault();
                    this.handleFilterSubmit();
                }
            });
        }
        
        // Listen for filter changes
        const statusSelect = document.querySelector('select[name="status"]');
        const locationSelect = document.querySelector('select[name="location"]');
        const resetBtn = document.querySelector('a[href*="service-report"]');
        
        if (statusSelect) {
            statusSelect.addEventListener('change', () => {
                if (this.isOfflineMode) {
                    this.captureFilters();
                    this.updateDisplay();
                }
            });
        }
        
        if (locationSelect) {
            locationSelect.addEventListener('change', () => {
                if (this.isOfflineMode) {
                    this.captureFilters();
                    this.updateDisplay();
                }
            });
        }
        
        if (resetBtn && this.isOfflineMode) {
            resetBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.resetFilters();
            });
        }
    }

    captureFilters() {
        const statusSelect = document.querySelector('select[name="status"]');
        const locationSelect = document.querySelector('select[name="location"]');
        
        if (statusSelect) this.filters.status = statusSelect.value;
        if (locationSelect) this.filters.location = locationSelect.value;
    }

    handleFilterSubmit() {
        console.log('[OfflineService] Filter submitted in offline mode');
        this.captureFilters();
        this.updateDisplay();
    }

    resetFilters() {
        this.filters = { status: '', location: '', search: '' };
        this.currentPage = 1; // Reset to page 1
        
        const statusSelect = document.querySelector('select[name="status"]');
        const locationSelect = document.querySelector('select[name="location"]');
        
        if (statusSelect) statusSelect.value = '';
        if (locationSelect) locationSelect.value = '';
        
        this.updateDisplay();
    }

    // ===== FILTERING & DISPLAY =====
    getFilteredMachines() {
        return this.allMachines.filter(machine => {
            // Status filter
            if (this.filters.status && machine.status !== this.filters.status) {
                return false;
            }
            
            // Location filter
            if (this.filters.location && machine.client_location !== this.filters.location) {
                return false;
            }
            
            // Search filter
            if (this.filters.search) {
                const searchTerm = this.filters.search;
                return (
                    machine.name.toLowerCase().includes(searchTerm) ||
                    machine.serial_number.toLowerCase().includes(searchTerm) ||
                    machine.model.toLowerCase().includes(searchTerm) ||
                    machine.client_location.toLowerCase().includes(searchTerm)
                );
            }
            
            return true;
        });
    }

    updateDisplay() {
        const filtered = this.getFilteredMachines();
        
        // Calculate pagination
        this.totalPages = Math.ceil(filtered.length / this.itemsPerPage);
        if (this.currentPage > this.totalPages && this.totalPages > 0) {
            this.currentPage = this.totalPages;
        }
        
        // Get items for current page
        const startIndex = (this.currentPage - 1) * this.itemsPerPage;
        const endIndex = startIndex + this.itemsPerPage;
        const paginatedMachines = filtered.slice(startIndex, endIndex);
        
        // Update card view
        const cardContainer = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2.lg\\:grid-cols-3');
        if (cardContainer) {
            this.renderCards(paginatedMachines, cardContainer);
        }
        
        // Update table view
        const tableBody = document.querySelector('table tbody');
        if (tableBody) {
            this.renderTable(paginatedMachines, tableBody);
        }
        
        // Update pagination links
        this.updatePaginationLinks(filtered.length);
    }

    updatePaginationLinks(totalItems) {
        const paginationContainer = document.querySelector('.bg-white.px-4.py-3.flex.items-center.justify-between');
        
        if (!paginationContainer) return;
        
        if (this.isOfflineMode) {
            // Create custom pagination for offline mode
            let paginationHTML = `
                <div class="flex items-center justify-between w-full">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">${(this.currentPage - 1) * this.itemsPerPage + 1}</span> 
                        to <span class="font-medium">${Math.min(this.currentPage * this.itemsPerPage, totalItems)}</span> 
                        of <span class="font-medium">${totalItems}</span> machines
                        <span class="text-yellow-600 ml-3"><i class="fas fa-wifi-off mr-1"></i>Offline Mode</span>
                    </div>
                    <div class="flex space-x-2">
            `;
            
            // Previous button
            if (this.currentPage > 1) {
                paginationHTML += `
                    <button onclick="window.offlineServiceSystem.goToPage(${this.currentPage - 1})" 
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-chevron-left mr-1"></i> Previous
                    </button>
                `;
            }
            
            // Page numbers
            const maxVisible = 5;
            let startPage = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
            let endPage = Math.min(this.totalPages, startPage + maxVisible - 1);
            
            if (endPage - startPage < maxVisible - 1) {
                startPage = Math.max(1, endPage - maxVisible + 1);
            }
            
            // First page and ellipsis
            if (startPage > 1) {
                paginationHTML += `
                    <button onclick="window.offlineServiceSystem.goToPage(1)" 
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">1</button>
                `;
                if (startPage > 2) {
                    paginationHTML += `<span class="px-2 py-2">...</span>`;
                }
            }
            
            // Page number buttons
            for (let i = startPage; i <= endPage; i++) {
                if (i === this.currentPage) {
                    paginationHTML += `
                        <button class="px-3 py-2 bg-blue-600 border border-blue-600 rounded-md text-sm font-medium text-white">
                            ${i}
                        </button>
                    `;
                } else {
                    paginationHTML += `
                        <button onclick="window.offlineServiceSystem.goToPage(${i})" 
                                class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                            ${i}
                        </button>
                    `;
                }
            }
            
            // Last page and ellipsis
            if (endPage < this.totalPages) {
                if (endPage < this.totalPages - 1) {
                    paginationHTML += `<span class="px-2 py-2">...</span>`;
                }
                paginationHTML += `
                    <button onclick="window.offlineServiceSystem.goToPage(${this.totalPages})" 
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                            ${this.totalPages}</button>
                `;
            }
            
            // Next button
            if (this.currentPage < this.totalPages) {
                paginationHTML += `
                    <button onclick="window.offlineServiceSystem.goToPage(${this.currentPage + 1})" 
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Next <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                `;
            }
            
            paginationHTML += `
                    </div>
                </div>
            `;
            
            paginationContainer.innerHTML = paginationHTML;
        }
    }

    goToPage(pageNumber) {
        if (pageNumber >= 1 && pageNumber <= this.totalPages) {
            this.currentPage = pageNumber;
            this.updateDisplay();
            
            // Scroll to top of machines list
            const container = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2.lg\\:grid-cols-3') || 
                            document.querySelector('table');
            if (container) {
                container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }

    renderCards(machines, container) {
        if (machines.length === 0) {
            container.innerHTML = `
                <div class="col-span-full bg-white rounded-lg shadow p-8 text-center">
                    <div class="text-gray-400 text-6xl mb-4">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No machines found</h3>
                    <p class="text-gray-500">Try adjusting your filters or search terms</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = machines.map(machine => this.getCardHTML(machine)).join('');
        this.attachCardEventListeners();
    }

    renderTable(machines, tbody) {
        if (machines.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        <i class="fas fa-inbox text-3xl mb-2"></i>
                        <p class="mt-2">No machines match your search</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = machines.map(machine => this.getTableRowHTML(machine)).join('');
        this.attachTableEventListeners();
    }

    getCardHTML(machine) {
        const statusClass = {
            'Operational': 'bg-green-100 text-green-800',
            'Maintenance': 'bg-yellow-100 text-yellow-800',
            'Standby': 'bg-blue-100 text-blue-800',
            'Not Operational': 'bg-red-100 text-red-800'
        }[machine.status] || 'bg-gray-100 text-gray-800';
        
        const serviceStatus = this.getServiceStatus(machine);
        
        return `
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300" data-machine-id="${machine.id}">
                <div class="relative">
                    <img class="h-48 w-full object-cover" 
                        src="${machine.image_path ? '/storage/' + machine.image_path : '/images/default-machine.jpg'}" 
                        alt="${machine.name}"
                        onerror="this.src='/images/default-machine.jpg'">
                </div>
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">${machine.name}</h3>
                            <p class="text-sm text-gray-500">ID: ${machine.serial_number}</p>
                        </div>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full ${statusClass}">
                            ${machine.status}
                        </span>
                    </div>
                    
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <div>
                            <p class="text-xs text-gray-500">Location</p>
                            <p class="text-sm font-medium">${machine.client_location}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Last Service</p>
                            <p class="text-sm font-medium">${machine.last_service_date ? new Date(machine.last_service_date).toLocaleDateString() : 'Never'}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Next PMS</p>
                            <p class="text-sm font-medium ${serviceStatus.class}">
                                ${machine.next_service_date ? new Date(machine.next_service_date).toLocaleDateString() : 'Not scheduled'}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Region</p>
                            <p class="text-sm font-medium">${machine.region || 'N/A'}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button class="w-full text-green-600 hover:text-green-900 complete-service px-4 py-2 rounded border border-green-200 hover:bg-green-50 transition-colors" 
                                data-machine-id="${machine.id}">
                            <i class="fas fa-wrench mr-1"></i> Complete Service
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    getTableRowHTML(machine) {
        const statusClass = {
            'Operational': 'bg-green-100 text-green-800',
            'Maintenance': 'bg-yellow-100 text-yellow-800',
            'Standby': 'bg-blue-100 text-blue-800',
            'Not Operational': 'bg-red-100 text-red-800'
        }[machine.status] || 'bg-gray-100 text-gray-800';
        
        const serviceStatus = this.getServiceStatus(machine);
        
        return `
            <tr data-machine-id="${machine.id}">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <img class="h-10 w-10 rounded-full object-cover" 
                                src="${machine.image_path ? '/storage/' + machine.image_path : '/images/default-machine.jpg'}" 
                                alt="${machine.name}"
                                onerror="this.src='/images/default-machine.jpg'">
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-gray-900">${machine.name}</div>
                            <div class="text-sm text-gray-500">${machine.model}</div>
                            <div class="text-xs text-gray-400">${machine.serial_number}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">${machine.client_location}</div>
                    <div class="text-sm text-gray-500">${machine.region || 'N/A'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusClass}">
                        ${machine.status}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${machine.last_service_date ? new Date(machine.last_service_date).toLocaleDateString() : 'Never'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="text-sm ${serviceStatus.class}">
                        ${machine.next_service_date ? new Date(machine.next_service_date).toLocaleDateString() : 'Not scheduled'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button class="text-green-600 hover:text-green-900 complete-service" data-machine-id="${machine.id}">
                        <i class="fas fa-wrench mr-1"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    getServiceStatus(machine) {
        if (!machine.next_service_date) {
            return { class: 'text-gray-600', text: 'Not scheduled' };
        }
        
        const nextDate = new Date(machine.next_service_date);
        const today = new Date();
        const daysUntil = Math.ceil((nextDate - today) / (1000 * 60 * 60 * 24));
        
        if (daysUntil < 0) {
            return { class: 'text-red-600 font-semibold', text: 'OVERDUE' };
        } else if (daysUntil <= 7) {
            return { class: 'text-yellow-600 font-semibold', text: 'DUE SOON' };
        } else {
            return { class: 'text-green-600', text: 'Upcoming' };
        }
    }

    attachCardEventListeners() {
        document.querySelectorAll('.complete-service').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const machineId = btn.dataset.machineId;
                window.serviceManager?.openServiceModal?.();
                window.serviceManager.currentMachineId = machineId;
            });
        });
    }

    attachTableEventListeners() {
        this.attachCardEventListeners();
    }

    // ===== PENDING REPORTS MANAGEMENT =====
    async updatePendingCount() {
        try {
            const pending = await this.getPendingReports();
            this.pendingReports = pending.length;
            this.updateOfflineUI();
        } catch (error) {
            console.error('[OfflineService] Error updating pending count:', error);
        }
    }

    async getPendingReports() {
        return new Promise((resolve, reject) => {
            const tx = this.db.transaction('pendingReports', 'readonly');
            const store = tx.objectStore('pendingReports');
            const request = store.getAll();
            
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    // ===== ONLINE/OFFLINE STATUS =====
    onOnline() {
        this.isOnline = true;
        this.isOfflineMode = false;
        this.updateOnlineStatus();
        
        console.log('[OfflineService] Back online!');
        this.showNotification('Connected', 'You are back online', 'success');
        
        // Sync data
        this.syncMachinesFromServer().catch(err => {
            console.error('[OfflineService] Failed to sync:', err);
        });
        
        // Sync pending reports
        setTimeout(() => {
            if (this.pendingReports > 0 && window.offlineManager) {
                window.offlineManager.syncPendingRecords();
            }
        }, 2000);
    }

    onOffline() {
        this.isOnline = false;
        this.isOfflineMode = true;
        this.updateOnlineStatus();
        
        console.log('[OfflineService] You are offline');
        this.showNotification('Offline Mode', 'You can still filter and submit reports', 'warning');
    }

    updateOnlineStatus() {
        const statusElement = document.querySelector('.offline-status-indicator');
        if (!statusElement) return;
        
        const statusDot = statusElement.querySelector('.status-dot');
        const statusText = statusElement.querySelector('.status-text');
        
        if (statusDot) {
            statusDot.classList.remove('bg-red-500', 'bg-green-500');
            statusDot.classList.add(this.isOnline ? 'bg-green-500' : 'bg-red-500');
        }
        
        if (statusText) {
            let text = this.isOnline ? 'Online' : 'Offline';
            if (this.pendingReports > 0) {
                text += ` (${this.pendingReports} pending)`;
            }
            statusText.textContent = text;
        }
    }

    updateOfflineUI() {
        this.updateOnlineStatus();
    }

    // ===== NOTIFICATIONS =====
    showOfflineNotification() {
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 left-4 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded shadow-lg z-50';
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-wifi-off text-yellow-600 text-xl mr-3"></i>
                <div>
                    <p class="font-semibold text-yellow-800">Offline Mode Active</p>
                    <p class="text-sm text-yellow-700">You can view, filter, and submit service reports. Data will sync when online.</p>
                </div>
                <button onclick="this.parentElement.remove()" class="ml-4 text-yellow-600 hover:text-yellow-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        document.body.appendChild(notification);
    }

    showNotification(title, message, type = 'info') {
        const colors = {
            success: 'bg-green-100 border-green-400 text-green-800',
            warning: 'bg-yellow-100 border-yellow-400 text-yellow-800',
            error: 'bg-red-100 border-red-400 text-red-800',
            info: 'bg-blue-100 border-blue-400 text-blue-800'
        };
        
        const icons = {
            success: 'check-circle',
            warning: 'exclamation-circle',
            error: 'exclamation-triangle',
            info: 'info-circle'
        };
        
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 ${colors[type]} border-l-4 p-4 rounded shadow-lg z-50`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-${icons[type]} mr-3"></i>
                <div>
                    <p class="font-semibold">${title}</p>
                    <p class="text-sm">${message}</p>
                </div>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.transition = 'opacity 0.3s ease';
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 4000);
    }

    showError(title, message) {
        this.showNotification(title, message, 'error');
    }
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', async () => {
    console.log('[OfflineService] Starting initialization...');
    
    // Wait for service manager to be ready
    let attempts = 0;
    const waitForServiceManager = setInterval(() => {
        if (window.serviceManager || attempts > 30) {
            clearInterval(waitForServiceManager);
            
            // Initialize offline system
            if (!window.offlineServiceSystem) {
                window.offlineServiceSystem = new OfflineServiceSystem();
            }
        }
        attempts++;
    }, 100);
});