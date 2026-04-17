// ============================================
// COMPLETE SERVICE DRAFT MANAGER - FIXED VERSION
// Handles ONLY draft saving - completely separate from service submission
// Auto-clears draft after successful submission
// ============================================

class ServiceDraftManager {
    constructor() {
        this.draftKeyPrefix = 'service_draft_';
        this.currentMachineId = null;
        this.autoSaveInterval = null;
        this.hasUnsavedChanges = false;
        this.isModalOpen = false;
        
        this.init();
    }

    init() {
        console.log('[ServiceDraftManager] Initializing...');
        this.setupEventListeners();
        this.setupAutoSave();
        this.setupPageReload();
        this.setupDraftButtons();
        console.log('[ServiceDraftManager] Initialized successfully');
    }

    // ===== BUTTON SETUP =====
    setupDraftButtons() {
        // Save Draft button
        const saveDraftBtn = document.getElementById('save-draft-btn');
        if (saveDraftBtn) {
            saveDraftBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.saveDraftManually();
            });
        }

        // Clear Draft button
        const clearDraftBtn = document.getElementById('clear-draft-btn');
        if (clearDraftBtn) {
            clearDraftBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.clearCurrentDraft();
            });
        }

        // Form submission button - clear draft after success
        const submitBtn = document.getElementById('submit-service-btn');
        if (submitBtn) {
            const originalClick = submitBtn.onclick;
            submitBtn.addEventListener('click', (e) => {
                // This will be called after successful submission
                setTimeout(() => {
                    if (this.currentMachineId) {
                        this.clearDraftAfterSubmission(this.currentMachineId);
                    }
                }, 1000);
            });
        }
    }

    // ===== EVENT LISTENERS =====
    setupEventListeners() {
        // Listen for modal opening via complete-service buttons
        document.addEventListener('click', (e) => {
            const completeServiceBtn = e.target.closest('.complete-service');
            if (completeServiceBtn) {
                e.preventDefault();
                const machineId = completeServiceBtn.dataset.machineId;
                if (machineId) {
                    setTimeout(() => {
                        this.currentMachineId = machineId;
                        this.isModalOpen = true;
                        this.checkForDraft(machineId);
                        this.updateClearDraftButton();
                    }, 500); // Delay to let modal open first
                }
            }
        });

        // Detect form changes
        const form = document.getElementById('service-form');
        if (form) {
            // Add listeners to all form inputs
            const inputs = form.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('change', () => {
                    this.hasUnsavedChanges = true;
                });
                
                if (input.type !== 'checkbox' && input.type !== 'radio') {
                    input.addEventListener('input', () => {
                        this.hasUnsavedChanges = true;
                    });
                }
            });

            // Special handling for checkboxes and radios
            form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(input => {
                input.addEventListener('change', () => {
                    this.hasUnsavedChanges = true;
                });
            });

            // Listen for signature changes
            this.setupSignatureListener();
            
            // Listen for parts changes
            this.setupPartsListener();
        }

        // Listen for modal close
        document.addEventListener('click', (e) => {
            if (e.target.id === 'service-modal' || 
                e.target.closest('[onclick*="closeServiceModal"]') ||
                (e.target.classList.contains('fixed') && e.target.id === 'service-modal')) {
                if (this.isModalOpen && this.hasUnsavedChanges) {
                    this.promptSaveBeforeClose();
                }
            }
        });
    }

    setupSignatureListener() {
        const signatureCanvas = document.getElementById('signature-pad');
        if (!signatureCanvas || !window.serviceManager) return;

        // Monitor signature changes
        const originalStopDrawing = window.serviceManager.stopSignatureDrawing?.bind(window.serviceManager);
        if (window.serviceManager && originalStopDrawing) {
            window.serviceManager.stopSignatureDrawing = () => {
                originalStopDrawing();
                this.hasUnsavedChanges = true;
            };
        }

        // Monitor clear signature
        const clearBtn = document.getElementById('clear-signature');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                this.hasUnsavedChanges = true;
            });
        }
    }

    setupPartsListener() {
        const partsContainer = document.getElementById('parts-container');
        if (!partsContainer) return;

        // Listen for parts input changes
        partsContainer.addEventListener('input', (e) => {
            if (e.target.matches('input[name="qty[]"], input[name="particulars[]"], input[name="si_dr_no[]"]')) {
                this.hasUnsavedChanges = true;
            }
        });

        // Listen for remove part buttons
        partsContainer.addEventListener('click', (e) => {
            if (e.target.closest('.remove-part-btn')) {
                this.hasUnsavedChanges = true;
            }
        });
    }

    // ===== DRAFT SAVING =====
    saveDraftManually() {
        if (!this.currentMachineId) {
            this.showToast('error', 'No machine selected', 2000);
            return false;
        }

        const formData = this.collectFormData();
        if (!this.hasData(formData)) {
            this.showToast('warning', 'No form data to save', 2000);
            return false;
        }

        const draftKey = this.draftKeyPrefix + this.currentMachineId;
        
        try {
            localStorage.setItem(draftKey, JSON.stringify(formData));
            this.hasUnsavedChanges = false;
            
            // Update clear draft button visibility
            this.updateClearDraftButton();
            
            this.showToast('success', 'Draft saved successfully!', 2000);
            console.log('[ServiceDraftManager] Manually saved draft for machine:', this.currentMachineId);
            return true;
        } catch (error) {
            console.error('[ServiceDraftManager] Error saving:', error);
            this.showToast('error', 'Failed to save draft', 2000);
            return false;
        }
    }

    // ===== DRAFT LOADING =====
    checkForDraft(machineId) {
        const draftKey = this.draftKeyPrefix + machineId;
        const draftData = localStorage.getItem(draftKey);
        
        if (draftData) {
            try {
                const draft = JSON.parse(draftData);
                this.showDraftPrompt(machineId, draft);
            } catch (error) {
                console.error('[ServiceDraftManager] Error parsing draft:', error);
                localStorage.removeItem(draftKey);
            }
        }
    }

    showDraftPrompt(machineId, draftData) {
        const progress = this.calculateProgress(draftData);
        const savedDate = new Date(draftData.savedAt);
        
        Swal.fire({
            title: 'Saved Draft Found',
            html: `
                <div class="text-left">
                    <p class="mb-3">You have a saved draft for this machine:</p>
                    <div class="bg-blue-50 p-4 rounded-lg mb-4 space-y-2">
                        <p><strong>📅 Saved:</strong> ${savedDate.toLocaleString()}</p>
                        <p><strong>📊 Completion:</strong></p>
                        <div class="w-full bg-gray-300 rounded-full h-2 mt-1">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: ${progress}%"></div>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">${progress}% complete</p>
                    </div>
                    <p class="text-sm text-gray-500">What would you like to do?</p>
                </div>
            `,
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: '✏️ Continue Editing',
            cancelButtonText: '🆕 Start Fresh',
            confirmButtonColor: '#3B82F6',
            cancelButtonColor: '#6B7280',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showDenyButton: true,
            denyButtonText: '🗑️ Delete Draft',
            denyButtonColor: '#EF4444'
        }).then((result) => {
            if (result.isConfirmed) {
                this.loadDraft(machineId);
            } else if (result.isDenied) {
                this.deleteDraft(machineId);
                this.showToast('info', 'Draft deleted', 2000);
            } else {
                // Start fresh - just clear the form
                this.clearForm();
            }
        });
    }

    loadDraft(machineId) {
        const draftKey = this.draftKeyPrefix + machineId;
        const draftData = JSON.parse(localStorage.getItem(draftKey));
        
        if (!draftData) return;

        this.restoreFormData(draftData);
        this.showDraftLoadedIndicator(draftData.savedAt);
        this.hasUnsavedChanges = false;
        
        console.log('[ServiceDraftManager] Draft loaded for machine:', machineId);
        this.showToast('success', 'Draft loaded successfully!', 2000);
    }

    restoreFormData(draftData) {
        const form = document.getElementById('service-form');
        if (!form) return;

        // Service Types
        if (Array.isArray(draftData.service_type)) {
            // Clear all checkboxes first
            document.querySelectorAll('input[name="service_type[]"]').forEach(cb => {
                cb.checked = false;
            });
            
            // Check the saved ones
            draftData.service_type.forEach(type => {
                const checkbox = document.querySelector(`input[name="service_type[]"][value="${type}"]`);
                if (checkbox) {
                    checkbox.checked = true;
                } else {
                    // Handle custom "Others"
                    const othersCheckbox = document.getElementById('others-checkbox');
                    const othersInput = document.getElementById('others-input');
                    if (othersCheckbox && othersInput) {
                        othersCheckbox.checked = true;
                        othersInput.classList.remove('hidden');
                        const input = othersInput.querySelector('input');
                        if (input) input.value = type;
                    }
                }
            });
        }

        // Text Fields
        ['identification', 'root_cause', 'action_taken', 'recommendations', 'approved_by'].forEach(field => {
            const element = form.querySelector(`[name="${field}"]`);
            if (element && draftData[field]) {
                element.value = draftData[field];
            }
        });

        // Equipment Status
        if (draftData.equipment_status) {
            const radio = form.querySelector(`input[name="equipment_status"][value="${draftData.equipment_status}"]`);
            if (radio) radio.checked = true;
        }

        // Parts
        if (Array.isArray(draftData.qty) && draftData.qty.length > 0) {
            const container = document.getElementById('parts-container');
            if (container) {
                // Clear existing parts except the first row
                const rows = container.querySelectorAll('.part-row');
                rows.forEach((row, index) => {
                    if (index > 0) row.remove();
                });
                
                // Clear first row
                const firstRowInputs = container.querySelectorAll('input');
                firstRowInputs.forEach(input => input.value = '');
                
                // Add saved parts
                draftData.qty.forEach((qty, index) => {
                    if (qty && draftData.particulars?.[index]) {
                        this.addPartRow(
                            qty,
                            draftData.particulars[index],
                            draftData.si_dr_no?.[index] || ''
                        );
                    }
                });
            }
        }

        // Signature
        if (draftData.medtech_signature) {
            const signatureData = document.getElementById('signature-data');
            const signatureImage = document.getElementById('signature-image');
            const signaturePreview = document.getElementById('signature-preview');
            
            if (signatureData) signatureData.value = draftData.medtech_signature;
            if (signatureImage) {
                signatureImage.src = draftData.medtech_signature;
                if (signaturePreview) signaturePreview.classList.remove('hidden');
            }
            
            // Restore signature canvas if possible
            if (window.serviceManager?.redrawSignature && draftData.signaturePaths) {
                window.serviceManager.signaturePaths = draftData.signaturePaths;
                setTimeout(() => {
                    window.serviceManager.redrawSignature();
                }, 100);
            }
        }
    }

    addPartRow(qty, particulars, siDrNo) {
        const container = document.getElementById('parts-container');
        if (!container) return;

        const row = document.createElement('div');
        row.className = 'grid grid-cols-3 gap-2 mb-2 part-row';
        row.innerHTML = `
            <input type="number" name="qty[]" placeholder="Qty" value="${qty}" 
                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <input type="text" name="particulars[]" placeholder="Particulars" value="${particulars || ''}" 
                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <div class="flex gap-2">
                <input type="text" name="si_dr_no[]" placeholder="S.I./D.R. No." value="${siDrNo || ''}" 
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <button type="button" class="text-red-600 hover:text-red-800 px-2 remove-part-btn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        row.querySelector('.remove-part-btn').addEventListener('click', (e) => {
            e.preventDefault();
            row.remove();
            this.hasUnsavedChanges = true;
        });
        
        container.appendChild(row);
    }

    // ===== DRAFT MANAGEMENT =====
    updateClearDraftButton() {
        const clearDraftBtn = document.getElementById('clear-draft-btn');
        if (!clearDraftBtn) return;

        const draftKey = this.draftKeyPrefix + this.currentMachineId;
        const hasDraft = localStorage.getItem(draftKey);
        
        if (hasDraft && this.currentMachineId) {
            clearDraftBtn.classList.remove('hidden');
        } else {
            clearDraftBtn.classList.add('hidden');
        }
    }

    clearCurrentDraft() {
        if (!this.currentMachineId) {
            this.showToast('error', 'No machine selected', 2000);
            return;
        }

        Swal.fire({
            title: 'Delete Draft?',
            text: 'This will permanently delete your saved draft for this machine.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#6B7280'
        }).then((result) => {
            if (result.isConfirmed) {
                this.deleteDraft(this.currentMachineId);
                this.clearForm();
                this.showToast('info', 'Draft deleted', 2000);
                
                // Update button visibility
                this.updateClearDraftButton();
            }
        });
    }

    deleteDraft(machineId) {
        const draftKey = this.draftKeyPrefix + machineId;
        localStorage.removeItem(draftKey);
        this.hasUnsavedChanges = false;
        console.log('[ServiceDraftManager] Draft deleted for machine:', machineId);
    }

    /**
     * Auto-clear draft after successful service completion
     * This should be called by the service form submission
     */
    clearDraftAfterSubmission(machineId) {
        const draftKey = this.draftKeyPrefix + machineId;
        localStorage.removeItem(draftKey);
        this.hasUnsavedChanges = false;
        
        // Hide clear draft button
        this.updateClearDraftButton();
        
        console.log('[ServiceDraftManager] Draft cleared after submission for machine:', machineId);
        this.showToast('success', 'Draft cleared after successful submission', 2000);
    }

    // ===== FORM DATA HANDLING =====
    collectFormData() {
        const form = document.getElementById('service-form');
        if (!form) return {};

        const data = {};

        // Service Types
        const serviceTypes = [];
        document.querySelectorAll('input[name="service_type[]"]:checked').forEach(cb => {
            if (cb.value) serviceTypes.push(cb.value);
        });
        
        // Custom "Others"
        const othersInput = document.getElementById('others-input');
        if (othersInput && !othersInput.classList.contains('hidden')) {
            const customInput = othersInput.querySelector('input');
            if (customInput?.value) serviceTypes.push(customInput.value);
        }
        data.service_type = serviceTypes;

        // Text Fields
        ['identification', 'root_cause', 'action_taken', 'recommendations', 'approved_by'].forEach(field => {
            const element = form.querySelector(`[name="${field}"]`);
            data[field] = element ? element.value : '';
        });

        // Equipment Status
        const equipmentStatus = form.querySelector('input[name="equipment_status"]:checked');
        data.equipment_status = equipmentStatus ? equipmentStatus.value : '';

        // Parts
        const qtyInputs = form.querySelectorAll('input[name="qty[]"]');
        const particularsInputs = form.querySelectorAll('input[name="particulars[]"]');
        const siDrInputs = form.querySelectorAll('input[name="si_dr_no[]"]');
        
        data.qty = [];
        data.particulars = [];
        data.si_dr_no = [];

        qtyInputs.forEach((input, index) => {
            if (input.value && particularsInputs[index]?.value) {
                data.qty.push(input.value);
                data.particulars.push(particularsInputs[index].value);
                data.si_dr_no.push(siDrInputs[index]?.value || '');
            }
        });

        // Signature
        const signatureData = document.getElementById('signature-data');
        data.medtech_signature = signatureData ? signatureData.value : '';

        // Save signature paths if available
        if (window.serviceManager?.signaturePaths) {
            data.signaturePaths = window.serviceManager.signaturePaths;
        }

        data.savedAt = new Date().toISOString();

        return data;
    }

    hasData(formData) {
        const hasText = formData.identification || formData.root_cause || formData.action_taken;
        const hasSelection = (formData.service_type?.length > 0) || formData.equipment_status;
        const hasParts = formData.qty?.length > 0;
        const hasSignature = formData.medtech_signature;
        
        return hasText || hasSelection || hasParts || hasSignature;
    }

    // ===== AUTO-SAVE FUNCTIONALITY =====
    setupAutoSave() {
        if (this.autoSaveInterval) {
            clearInterval(this.autoSaveInterval);
        }

        // Auto-save every 30 seconds if there are unsaved changes
        this.autoSaveInterval = setInterval(() => {
            if (this.currentMachineId && this.hasUnsavedChanges && this.isModalOpen) {
                this.autoSaveDraft();
            }
        }, 30000);
    }

    autoSaveDraft() {
        if (!this.currentMachineId || !this.hasUnsavedChanges) return;

        const formData = this.collectFormData();
        if (!this.hasData(formData)) return;

        const draftKey = this.draftKeyPrefix + this.currentMachineId;
        
        try {
            localStorage.setItem(draftKey, JSON.stringify(formData));
            this.hasUnsavedChanges = false;
            console.log('[ServiceDraftManager] Auto-saved draft for machine:', this.currentMachineId);
        } catch (error) {
            console.error('[ServiceDraftManager] Error auto-saving:', error);
        }
    }

    // ===== PAGE RELOAD HANDLING =====
    setupPageReload() {
        window.addEventListener('beforeunload', (e) => {
            if (this.currentMachineId && this.hasUnsavedChanges && this.isModalOpen) {
                this.autoSaveDraft();
                
                // Show confirmation dialog if needed
                if (this.hasUnsavedChanges) {
                    e.preventDefault();
                    e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                }
            }
        });
    }

    // ===== MODAL CLOSE HANDLING =====
    promptSaveBeforeClose() {
        if (!this.hasUnsavedChanges) {
            this.closeModal();
            return;
        }

        Swal.fire({
            title: 'Unsaved Changes',
            text: 'You have unsaved changes in the form. Would you like to save as draft before closing?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Save Draft',
            cancelButtonText: 'Discard Changes',
            showDenyButton: true,
            denyButtonText: 'Cancel',
            confirmButtonColor: '#3B82F6',
            cancelButtonColor: '#EF4444',
            denyButtonColor: '#6B7280'
        }).then((result) => {
            if (result.isConfirmed) {
                // Save draft and close
                if (this.saveDraftManually()) {
                    this.closeModal();
                }
            } else if (result.isDismissed && result.dismiss === Swal.DismissReason.cancel) {
                // Discard and close
                this.closeModal();
            }
            // If "Cancel" is clicked, do nothing (stay in modal)
        });
    }

    closeModal() {
        this.isModalOpen = false;
        this.currentMachineId = null;
        this.hasUnsavedChanges = false;
        
        // Close the modal
        const modal = document.getElementById('service-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
        
        // Clear form
        this.clearForm();
    }

    // ===== FORM UTILITIES =====
    clearForm() {
        const form = document.getElementById('service-form');
        if (form) {
            form.reset();
            
            // Clear signature
            const signatureData = document.getElementById('signature-data');
            if (signatureData) signatureData.value = '';
            
            // Clear signature preview
            const signaturePreview = document.getElementById('signature-preview');
            if (signaturePreview) signaturePreview.classList.add('hidden');
            
            // Clear signature canvas if serviceManager exists
            if (window.serviceManager?.clearSignature) {
                window.serviceManager.clearSignature();
            }
            
            // Clear parts
            const partsContainer = document.getElementById('parts-container');
            if (partsContainer) {
                const rows = partsContainer.querySelectorAll('.part-row');
                rows.forEach((row, index) => {
                    if (index > 0) row.remove();
                });
                
                // Clear first row inputs
                const firstRowInputs = partsContainer.querySelectorAll('input');
                firstRowInputs.forEach(input => input.value = '');
            }
            
            // Clear others checkbox
            const othersCheckbox = document.getElementById('others-checkbox');
            const othersInput = document.getElementById('others-input');
            if (othersCheckbox) othersCheckbox.checked = false;
            if (othersInput) {
                othersInput.classList.add('hidden');
                const input = othersInput.querySelector('input');
                if (input) input.value = '';
            }
        }
        
        this.hasUnsavedChanges = false;
    }

    // ===== UI INDICATORS =====
    showDraftLoadedIndicator(savedAt) {
        const indicator = document.getElementById('draft-status-indicator');
        if (!indicator) return;

        const timeAgo = this.getTimeAgo(new Date(savedAt));
        indicator.innerHTML = `
            <div class="flex items-center justify-between bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-blue-600 text-lg mr-3"></i>
                    <div>
                        <p class="font-semibold text-blue-800 text-sm">Draft Loaded & Active</p>
                        <p class="text-xs text-blue-600">Saved ${timeAgo} • Auto-saving every 30 seconds</p>
                    </div>
                </div>
                <button type="button" onclick="window.serviceDraftManager.clearCurrentDraft()" 
                        class="text-red-600 hover:text-red-800 text-sm">
                    <i class="fas fa-trash-alt mr-1"></i> Clear
                </button>
            </div>
        `;
    }

    getTimeAgo(date) {
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

        if (diffMins < 1) return 'just now';
        if (diffMins < 60) return `${diffMins} minute${diffMins !== 1 ? 's' : ''} ago`;
        if (diffHours < 24) return `${diffHours} hour${diffHours !== 1 ? 's' : ''} ago`;
        if (diffDays === 1) return 'yesterday';
        if (diffDays < 7) return `${diffDays} days ago`;
        
        return date.toLocaleDateString();
    }

    calculateProgress(draftData) {
        const fields = [
            'service_type', 'identification', 'root_cause', 'action_taken',
            'equipment_status', 'approved_by', 'medtech_signature'
        ];
        
        let completed = 0;
        fields.forEach(field => {
            if (draftData[field]) {
                if (Array.isArray(draftData[field])) {
                    if (draftData[field].length > 0) completed++;
                } else if (typeof draftData[field] === 'string' && draftData[field].trim().length > 0) {
                    completed++;
                } else if (draftData[field]) {
                    completed++;
                }
            }
        });

        return Math.round((completed / fields.length) * 100);
    }

    // ===== NOTIFICATIONS =====
    showToast(type, message, duration = 3000) {
        // Remove existing toast if any
        const existingToast = document.querySelector('.draft-toast');
        if (existingToast) {
            existingToast.remove();
        }
        
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-yellow-500',
            info: 'bg-blue-500'
        };
        
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        
        const toast = document.createElement('div');
        toast.className = `draft-toast fixed bottom-4 right-4 ${colors[type]} text-white px-4 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2`;
        toast.innerHTML = `
            <i class="fas fa-${icons[type]}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transition = 'opacity 0.3s ease';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
}

// ===== GLOBAL FUNCTIONS =====
function closeServiceModalWithConfirmation() {
    if (window.serviceDraftManager) {
        window.serviceDraftManager.promptSaveBeforeClose();
    } else {
        closeServiceModal();
    }
}

function closeServiceModal() {
    const modal = document.getElementById('service-modal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
    
    if (window.serviceDraftManager) {
        window.serviceDraftManager.isModalOpen = false;
        window.serviceDraftManager.currentMachineId = null;
        window.serviceDraftManager.hasUnsavedChanges = false;
    }
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    // Initialize ServiceDraftManager
    if (!window.serviceDraftManager) {
        window.serviceDraftManager = new ServiceDraftManager();
    }
    
    // Add CSS for toast animations
    if (!document.querySelector('#draft-toast-styles')) {
        const style = document.createElement('style');
        style.id = 'draft-toast-styles';
        style.textContent = `
            .draft-toast {
                animation: slideIn 0.3s ease forwards;
            }
            
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            #clear-draft-btn.hidden {
                display: none !important;
            }
        `;
        document.head.appendChild(style);
    }
    
    // Handle modal backdrop click
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('service-modal');
        if (modal && e.target === modal) {
            closeServiceModalWithConfirmation();
        }
    });
    
    // Handle Escape key
    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('service-modal');
        if (modal && !modal.classList.contains('hidden') && e.key === 'Escape') {
            closeServiceModalWithConfirmation();
        }
    });
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ServiceDraftManager;
}