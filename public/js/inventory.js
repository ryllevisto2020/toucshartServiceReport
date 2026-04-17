/**
 * UNIFIED INVENTORY MANAGEMENT SYSTEM
 * Single workflow for all unit movements including box removals
 */

class InventoryManager {
    constructor() {
        this.html5QrCode = null;
        this.isScanning = false;
        this.lastScannedCode = '';
        this.lastScanTime = 0;
        this.SCAN_COOLDOWN = 2000;
        this.boxContentCounter = 0;
        this.generatedBarcodes = [];
        this.clients = [];
        
        this.init();
    }

    async init() {
        this.bindEvents();
        await this.loadClients();
        console.log('Unified Inventory System initialized');
    }

    async loadClients() {
        try {
            const response = await fetch('/inventory/clients');
            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    this.clients = data.clients || [];
                }
            }
        } catch (error) {
            console.error('Failed to load clients:', error);
            this.clients = [];
        }
    }

    bindEvents() {
        this.safeAddEventListener('addItemForm', 'submit', (e) => this.submitAddItemForm(e));
        this.safeAddEventListener('editItemForm', 'submit', (e) => this.submitEditItemForm(e));
        this.safeAddEventListener('categorySelect', 'change', (e) => this.handleCategoryChange(e));
        this.safeAddEventListener('unitSelect', 'change', (e) => this.handleUnitChange(e));
        this.safeAddEventListener('storageCondition', 'change', (e) => this.handleStorageConditionChange(e));
        this.safeAddEventListener('manualBarcode', 'keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.lookupManual();
            }
        });

        // Unit change handler in edit modal
        const editUnitSelect = this.getElement('editUnitSelect');
        if (editUnitSelect) {
            editUnitSelect.addEventListener('change', (e) => {
                const boxSection = this.getElement('editBoxSection');
                const piecesInput = this.getElement('editPiecesPerBox');
                
                if (e.target.value === 'box') {
                    boxSection?.classList.remove('hidden');
                    if (piecesInput && !piecesInput.value) {
                        piecesInput.value = '1';
                    }
                } else {
                    boxSection?.classList.add('hidden');
                }
            });
        }
    }

    safeAddEventListener(elementId, event, handler) {
        const element = document.getElementById(elementId);
        if (element) {
            element.addEventListener(event, handler);
        }
    }

    getElement(id) {
        return document.getElementById(id);
    }

    // Modal Management
    openModal(modalId) {
        const modal = this.getElement(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    closeModal(modalId) {
        const modal = this.getElement(modalId);
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    }

    showSuccess(title, message) {
        Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            confirmButtonColor: '#2563eb',
            timer: 3000,
            timerProgressBar: true
        });
    }

    showError(title, message) {
        Swal.fire({
            icon: 'error',
            title: title,
            text: message,
            confirmButtonColor: '#dc2626'
        });
    }

    /**
     * UNIFIED MOVEMENT - Single entry point for all movements
     */
    async initiateUnitMovement(unitId, isBoxRemoval = false) {
        await this.loadClients();

        try {
            const response = await fetch(`/inventory/lookup/unit/${unitId}`);
            
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                console.error('Non-JSON response from unit details:', text);
                throw new Error('Failed to load unit details: Server error');
            }

            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to load unit details');
            }

            const unit = data.unit;
            
            console.log('Unit details:', unit); // Debug log
            
            if (isBoxRemoval && !unit.is_box) {
                this.showError('Invalid Action', 'This unit is not a box');
                return;
            }

            if (isBoxRemoval && unit.is_box_empty) {
                this.showError('Box Empty', 'This box has no remaining contents');
                return;
            }

            await this.showUnifiedMovementModal(unit, isBoxRemoval);

        } catch (error) {
            console.error('Movement initiation failed:', error);
            this.showError('Error', error.message || 'Failed to initiate movement');
        }
    }

    async showUnifiedMovementModal(unit, isBoxRemoval) {
        const clientOptions = this.clients.map(client => 
            `<option value="${client.id}">${client.display_name || client.name}</option>`
        ).join('');

        const boxRemovalSection = isBoxRemoval ? this.buildBoxRemovalSection(unit) : '';

        const { value: formValues } = await Swal.fire({
            title: isBoxRemoval ? 'Remove Items from Box' : 'Update Unit Status',
            html: `
                <div class="text-left space-y-4 max-h-[70vh] overflow-y-auto p-2">
                    ${isBoxRemoval ? `
                        <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg mb-4">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                <div>
                                    <p class="font-semibold text-blue-900">📦 ${unit.serial_number}</p>
                                    <p class="text-sm text-blue-700">Current: ${unit.remaining_pieces} / ${unit.total_pieces} pcs</p>
                                </div>
                            </div>
                        </div>
                        ${boxRemovalSection}
                    ` : `
                        <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg mb-4">
                            <p class="font-semibold text-blue-900">${unit.item_name}</p>
                            <p class="text-sm text-blue-700 font-mono">${unit.serial_number}</p>
                            <p class="text-xs text-gray-600 mt-1">Current: ${unit.condition_text} @ ${unit.current_location || 'Office'}</p>
                        </div>
                    `}
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            ${isBoxRemoval ? 'Destination Status *' : 'New Status *'}
                        </label>
                        <select id="swal-condition" class="swal2-input w-full" required>
                            <option value="">Select Status</option>
                            ${isBoxRemoval ? `
                                <option value="for_installation">For Installation</option>
                                <option value="purchase">Purchase</option>
                                <option value="troubleshoot">Troubleshoot</option>
                                <option value="for_demo">For Demo</option>
                                <option value="pullout">Pullout to Client</option>
                                <option value="defective">Defective</option>
                                <option value="expired">Expired</option>
                                <option value="disposed">Disposed</option>
                            ` : `
                                <option value="in_stock">In Stock</option>
                                <option value="purchase">Purchase</option>
                                 <option value="troubleshoot">Troubleshoot</option>
                                <option value="for_demo">For Demo</option>
                                <option value="pullout">Pullout</option>
                                <option value="for_installation">For Installation</option>
                                <option value="defective">Defective</option>
                                <option value="returned_good">Returned (Good)</option>
                                <option value="returned_damaged">Returned (Damaged)</option>
                                <option value="expired">Expired</option>
                                <option value="disposed">Disposed</option>
                            `}
                        </select>
                    </div>
                    
                    <div id="location-section">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Client/Location</label>
                        <select id="swal-client" class="swal2-input w-full">
                            <option value="">Select Client</option>
                            ${clientOptions}
                            <option value="new">+ Create New Client</option>
                            <option value="custom">Custom Location</option>
                        </select>
                    </div>
                    
                    <div id="new-client-section" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Client Name *</label>
                        <input type="text" id="swal-new-client" class="swal2-input w-full" placeholder="Enter client name">
                    </div>
                    
                    <div id="custom-location-section" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Custom Location *</label>
                        <input type="text" id="swal-custom-location" class="swal2-input w-full" placeholder="Enter location">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Movement Date *</label>
                        <input type="date" id="swal-movement-date" class="swal2-input w-full" 
                               value="${new Date().toISOString().split('T')[0]}" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes *</label>
                        <textarea id="swal-notes" class="swal2-textarea w-full" rows="3" 
                                  placeholder="Describe the reason for this movement..." 
                                  required></textarea>
                    </div>
                </div>
            `,
            width: 700,
            showCancelButton: true,
            confirmButtonText: isBoxRemoval ? '✓ Remove & Update' : '✓ Update Status',
            confirmButtonColor: isBoxRemoval ? '#dc2626' : '#2563eb',
            cancelButtonText: 'Cancel',
            customClass: {
                popup: 'swal2-overflow-visible'
            },
            didOpen: () => {
                this.setupModalHandlers(unit, isBoxRemoval);
            },
            preConfirm: () => this.validateForm(isBoxRemoval)
        });

        if (formValues) {
            await this.submitUnifiedMovement(unit.id, formValues);
        }
    }

    setupModalHandlers(unit, isBoxRemoval) {
        // Condition change handler
        const conditionSelect = document.getElementById('swal-condition');
        const locationSection = document.getElementById('location-section');
        
        conditionSelect.addEventListener('change', (e) => {
            // For box removals, always show location
            // For regular units returning to stock, hide location (stays at Office)
            if (!isBoxRemoval && e.target.value === 'in_stock') {
                locationSection.classList.add('hidden');
            } else {
                locationSection.classList.remove('hidden');
            }
        });

        // Client selection handler
        const clientSelect = document.getElementById('swal-client');
        const newClientSection = document.getElementById('new-client-section');
        const customLocationSection = document.getElementById('custom-location-section');
        
        clientSelect.addEventListener('change', (e) => {
            newClientSection.classList.add('hidden');
            customLocationSection.classList.add('hidden');
            
            if (e.target.value === 'new') {
                newClientSection.classList.remove('hidden');
                document.getElementById('swal-new-client').required = true;
            } else if (e.target.value === 'custom') {
                customLocationSection.classList.remove('hidden');
                document.getElementById('swal-custom-location').required = true;
            }
        });

        // Box removal quantity handlers
        if (isBoxRemoval) {
            this.bindBoxRemovalQuantityHandlers(unit);
        }
    }

    buildBoxRemovalSection(unit) {
        if (!unit.box_contents || unit.box_contents.length === 0) {
            return '<p class="text-gray-500 text-center py-4">No contents available</p>';
        }

        return `
            <div class="bg-orange-50 border border-orange-200 p-4 rounded-lg mb-4">
                <h4 class="font-semibold text-orange-900 mb-3">Select Items to Remove</h4>
                <div class="space-y-3" id="box-items-container">
                    ${unit.box_contents.map((content, index) => `
                        <div class="bg-white p-3 rounded border border-gray-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-medium text-gray-900">${content.name}</span>
                                <span class="text-sm text-gray-500">Available: ${content.current_quantity} pcs</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <input type="number" 
                                       class="box-removal-qty flex-1 px-3 py-2 border border-gray-300 rounded text-sm"
                                       data-content-id="${content.id}"
                                       data-max="${content.current_quantity}"
                                       min="0" 
                                       max="${content.current_quantity}"
                                       placeholder="Quantity"
                                       value="0">
                                <button type="button" 
                                        class="px-3 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm"
                                        onclick="this.previousElementSibling.value = ${content.current_quantity}; this.previousElementSibling.dispatchEvent(new Event('input'));">
                                    All
                                </button>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <div class="mt-3 p-3 bg-orange-100 rounded border border-orange-300">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-orange-800 font-medium">Removing:</span>
                        <span id="removing-pieces" class="font-bold text-red-600">0 pcs</span>
                    </div>
                    <div class="flex justify-between items-center text-sm mt-1">
                        <span class="text-orange-800 font-medium">Will Remain:</span>
                        <span id="remaining-pieces" class="font-bold text-orange-900">${unit.remaining_pieces} pcs</span>
                    </div>
                </div>
            </div>
        `;
    }

    bindBoxRemovalQuantityHandlers(unit) {
        const qtyInputs = document.querySelectorAll('.box-removal-qty');
        const removingPiecesEl = document.getElementById('removing-pieces');
        const remainingPiecesEl = document.getElementById('remaining-pieces');

        const updateTotals = () => {
            let totalRemoving = 0;
            qtyInputs.forEach(input => {
                const qty = parseInt(input.value) || 0;
                totalRemoving += qty;
            });

            const remaining = unit.remaining_pieces - totalRemoving;

            removingPiecesEl.textContent = `${totalRemoving} pcs`;
            remainingPiecesEl.textContent = `${remaining} pcs`;

            removingPiecesEl.className = totalRemoving > 0 
                ? 'font-bold text-red-600' 
                : 'font-bold text-gray-500';
            
            remainingPiecesEl.className = remaining === 0 
                ? 'font-bold text-red-600' 
                : 'font-bold text-orange-900';
        };

        qtyInputs.forEach(input => {
            input.addEventListener('input', updateTotals);
        });
    }

    validateForm(isBoxRemoval) {
        const condition = document.getElementById('swal-condition').value;
        const clientId = document.getElementById('swal-client').value;
        const newClientName = document.getElementById('swal-new-client')?.value;
        const customLocation = document.getElementById('swal-custom-location')?.value;
        const movementDate = document.getElementById('swal-movement-date').value;
        const notes = document.getElementById('swal-notes').value;
        
        if (!condition) {
            Swal.showValidationMessage('Please select a status');
            return false;
        }

        // Location validation (skip if returning to stock for non-box items)
        if (isBoxRemoval || condition !== 'in_stock') {
            if (!clientId && !customLocation) {
                Swal.showValidationMessage('Please select a client or location');
                return false;
            }
        }
        
        if (clientId === 'new' && !newClientName) {
            Swal.showValidationMessage('Please enter client name');
            return false;
        }

        if (clientId === 'custom' && !customLocation) {
            Swal.showValidationMessage('Please enter custom location');
            return false;
        }

        if (!movementDate) {
            Swal.showValidationMessage('Please select movement date');
            return false;
        }

        if (!notes || notes.trim() === '') {
            Swal.showValidationMessage('Please provide notes describing this movement');
            return false;
        }

        const result = {
            condition: condition,
            client_id: clientId && clientId !== 'new' && clientId !== 'custom' ? clientId : null,
            new_client: clientId === 'new' ? newClientName : null,
            custom_location: clientId === 'custom' ? customLocation : null,
            movement_date: movementDate,
            notes: notes,
            is_box_removal: isBoxRemoval
        };

        if (isBoxRemoval) {
            const removals = this.collectBoxRemovals();
            if (removals.length === 0) {
                Swal.showValidationMessage('Please specify at least one item to remove');
                return false;
            }
            result.box_removals = removals;
        }

        return result;
    }

    collectBoxRemovals() {
        const removals = [];
        document.querySelectorAll('.box-removal-qty').forEach(input => {
            const quantity = parseInt(input.value) || 0;
            if (quantity > 0) {
                removals.push({
                    content_id: input.dataset.contentId,
                    quantity: quantity
                });
            }
        });
        return removals;
    }

    async submitUnifiedMovement(unitId, formData) {
        try {
            console.log('🚀 Submitting movement for unit:', unitId);
            console.log('📋 Form data:', JSON.stringify(formData, null, 2));
            
            const response = await fetch(`/inventory/units/${unitId}/unified-movement`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(formData)
            });

            console.log('Response status:', response.status);

            // First check if the response is ok
            if (!response.ok) {
                // If it's a server error, try to get JSON error message
                if (response.status >= 500) {
                    const errorText = await response.text();
                    console.error('❌ Server error response:', errorText);
                    throw new Error('Server error occurred. Please try again.');
                }
            }

            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                console.error('❌ Non-JSON response:', text.substring(0, 200));
                throw new Error('Server returned unexpected response. Please check server logs.');
            }

            const data = await response.json();
            console.log('✅ Server response:', data);

            if (data.success) {
                console.log('✅ Movement successful!');
                console.log('Unit update details:', {
                    condition: data.unit.condition,
                    location: data.unit.location,
                    remaining_pieces: data.unit.remaining_pieces
                });

                // Show success with detailed message
                this.showSuccess('Success!', data.message);
                
                // Wait 1.5 seconds then reload to show updated data
                setTimeout(() => {
                    console.log('🔄 Reloading page to show updated inventory...');
                    window.location.reload();
                }, 1500);
            } else {
                console.error('❌ Movement failed:', data.message);
                throw new Error(data.message || 'Movement failed');
            }
        } catch (error) {
            console.error('❌ Movement submission error:', error);
            
            // More specific error messages
            if (error.message.includes('Server error')) {
                this.showError('Server Error', 'The server encountered an error. Please check the logs and try again.');
            } else if (error.message.includes('unexpected response')) {
                this.showError('Server Error', 'The server returned an unexpected response. Please contact support.');
            } else {
                this.showError('Error', error.message || 'Failed to process movement');
            }
        }
    }

    // Serial Number Management
    generateSerialFields() {
        const quantity = parseInt(this.getElement('quantity')?.value || 0);
        const container = this.getElement('serialNumbersContainer');
        
        if (!container || quantity < 1 || quantity > 100) {
            if (container) {
                container.innerHTML = '<p class="text-sm text-gray-500 text-center py-4">Enter quantity (1-100)</p>';
            }
            return;
        }

        container.innerHTML = '';
        
        for (let i = 0; i < quantity; i++) {
            const div = document.createElement('div');
            div.className = 'serial-input-row flex items-center gap-3 p-3 bg-white border border-indigo-200 rounded-lg';
            div.innerHTML = `
                <div class="flex-none w-16 text-center">
                    <span class="text-sm font-semibold text-indigo-700">#${i + 1}</span>
                </div>
                <div class="flex-1">
                    <input type="text" 
                           name="serial_numbers[]" 
                           id="serial_${i}" 
                           placeholder="Serial number" 
                           required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-sm">
                </div>
            `;
            container.appendChild(div);
        }
    }

    // Category/Unit handlers
    handleCategoryChange(e) {
        const selectedValue = e.target.value;
        const selectedOption = e.target.options[e.target.selectedIndex];
        const selectedText = selectedOption.text;
        const newCategorySection = this.getElement('newCategorySection');
        const reagentSection = this.getElement('reagentSection');
        
        if (selectedValue === 'new') {
            newCategorySection?.classList.remove('hidden');
            const newCategoryInput = this.getElement('newCategoryName');
            if (newCategoryInput) newCategoryInput.required = true;
        } else {
            newCategorySection?.classList.add('hidden');
            const newCategoryInput = this.getElement('newCategoryName');
            if (newCategoryInput) newCategoryInput.required = false;
        }
        
        const isReagent = selectedText.toLowerCase().includes('reagent');
        this.toggleReagentSection(isReagent);
    }

    toggleReagentSection(show) {
        const reagentSection = this.getElement('reagentSection');
        const reagentFields = ['lotNumber', 'manufacturer', 'expirationDate', 'storageCondition'];
        
        if (show) {
            reagentSection?.classList.remove('hidden');
            reagentFields.forEach(id => {
                const el = this.getElement(id);
                if (el) el.required = true;
            });
        } else {
            reagentSection?.classList.add('hidden');
            reagentFields.forEach(id => {
                const el = this.getElement(id);
                if (el) el.required = false;
            });
        }
    }

    handleStorageConditionChange(e) {
        const value = e.target.value;
        const tempMin = this.getElement('storageTempMin');
        const tempMax = this.getElement('storageTempMax');
        
        if (!tempMin || !tempMax) return;
        
        const tempRanges = {
            'Room Temperature (15-25°C)': { min: 15, max: 25 },
            'Refrigerated (2-8°C)': { min: 2, max: 8 },
            'Frozen (-20°C)': { min: -25, max: -15 },
            'Ultra Cold (-80°C)': { min: -85, max: -75 },
        };
        
        if (tempRanges[value]) {
            tempMin.value = tempRanges[value].min;
            tempMax.value = tempRanges[value].max;
        } else if (value === 'custom') {
            tempMin.value = '';
            tempMax.value = '';
            tempMin.focus();
        }
    }

    handleUnitChange(e) {
        const boxSection = this.getElement('boxSection');
        const piecesPerBox = this.getElement('piecesPerBox');
        
        if (e.target.value === 'box') {
            boxSection?.classList.remove('hidden');
            if (piecesPerBox) piecesPerBox.required = true;
            if (this.boxContentCounter === 0) this.addBoxContent();
        } else {
            boxSection?.classList.add('hidden');
            if (piecesPerBox) piecesPerBox.required = false;
        }
    }

    addBoxContent() {
        this.boxContentCounter++;
        const container = this.getElement('boxContentsContainer');
        if (!container) return;

        const contentHtml = `
            <div class="flex gap-3 items-start border border-orange-200 p-3 rounded-lg bg-white" id="boxContent${this.boxContentCounter}">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Item Name *</label>
                    <input type="text" name="box_contents[${this.boxContentCounter}][name]" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="w-32">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Qty *</label>
                    <input type="number" name="box_contents[${this.boxContentCounter}][quantity]" min="1" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <button type="button" onclick="inventoryManager.removeBoxContent(${this.boxContentCounter})" 
                        class="mt-6 text-red-600 hover:text-red-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', contentHtml);
    }

    removeBoxContent(id) {
        this.getElement(`boxContent${id}`)?.remove();
    }

    async submitAddItemForm(e) {
        e.preventDefault();
        
        console.log('📝 Form submission started');

        // Get the form that was submitted
        const form = e.target;
        const formId = form.id;
        
        console.log('📋 Form ID:', formId);

        // Check if this is coming from addItemForm or editItemForm
        if (formId === 'editItemForm') {
            console.log('✏️ This is an EDIT form submission - redirecting to edit handler');
            return; // Let the editItemForm handler take over
        }

        // ========== HANDLE ADD NEW ITEM FORM ==========
        
        const categorySelect = document.getElementById('categorySelect');
        const selectedCategory = categorySelect?.value;
        const newCategoryName = document.getElementById('newCategoryName')?.value;
        
        if (!selectedCategory) {
            this.showError('Category Required', 'Please select a category');
            return;
        }
        
        if (selectedCategory === 'new' && !newCategoryName) {
            this.showError('New Category Required', 'Please enter category name');
            return;
        }

        const serialInputs = document.querySelectorAll('input[name="serial_numbers[]"]');
        const serials = Array.from(serialInputs).map(inp => inp.value.trim());
        const quantity = parseInt(document.getElementById('quantity')?.value || 0);
        
        if (serials.length !== quantity) {
            this.showError('Serial Mismatch', 
                `Expected ${quantity} serial numbers, got ${serials.length}`);
            return;
        }

        try {
            // Build FormData for file uploads (if needed)
            const formData = new FormData(form);
            
            // Ensure category is properly set
            if (selectedCategory === 'new') {
                formData.delete('category_id');
            } else {
                formData.delete('new_category');
            }

            console.log('📤 Sending to /inventory/store');
            
            const response = await fetch('/inventory/store', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });

            console.log('Response status:', response.status);

            const data = await response.json();
            console.log('✅ Server response:', data);

            if (data.success) {
                this.closeModal('addModal');
                this.generatedBarcodes = data.barcodes;
                this.showBarcodePreview(data);
                this.showSuccess('Items Added', 
                    `${data.quantity} units added to inventory`);
                    
                form.reset();
                document.getElementById('serialNumbersContainer').innerHTML = 
                    '<p class="text-sm text-gray-500 text-center py-4">Enter quantity</p>';
                document.getElementById('boxContentsContainer').innerHTML = '';
                this.boxContentCounter = 0;
            } else {
                if (data.errors) {
                    const errorMessages = Object.values(data.errors)
                        .flat()
                        .join('\n');
                    this.showError('Validation Failed', errorMessages);
                } else {
                    throw new Error(data.message || 'Failed to add items');
                }
            }
        } catch (error) {
            console.error('❌ Error:', error);
            this.showError('Error', error.message);
        }
    }

    async submitEditItemForm(e) {
        e.preventDefault();
        
        console.log('✏️ Edit form submission started');
        
        const itemId = document.getElementById('editItemId').value;
        
        if (!itemId) {
            this.showError('Error', 'Item ID is missing');
            return;
        }

        // Collect form data as JSON
        const formData = {
            name: document.getElementById('editItemName').value.trim(),
            category_id: document.getElementById('editCategorySelect').value,
            description: document.getElementById('editItemDescription').value.trim() || null,
            minimum_stock: parseInt(document.getElementById('editMinimumStock').value) || 0,
            unit: document.getElementById('editUnitSelect').value,
            default_location: document.getElementById('editLocation').value || null,
            requires_lot_number: document.getElementById('editRequiresLotNumber').value === '1',
            requires_manufacturer: document.getElementById('editRequiresManufacturer').value === '1',
            requires_expiration: document.getElementById('editRequiresExpiration').value === '1',
            requires_storage_condition: document.getElementById('editRequiresStorageCondition').value === '1',
        };

        // Add pieces_per_box if unit is box
        if (formData.unit === 'box') {
            const piecesPerBox = document.getElementById('editPiecesPerBox').value;
            formData.pieces_per_box = parseInt(piecesPerBox) || 1;
        }

        // Validate required fields
        if (!formData.name) {
            this.showError('Validation Error', 'Item name is required');
            return;
        }

        if (!formData.category_id) {
            this.showError('Validation Error', 'Category is required');
            return;
        }

        console.log('📤 Sending to /inventory/items/' + itemId);
        console.log('Data:', JSON.stringify(formData, null, 2));

        try {
            const response = await fetch(`/inventory/items/${itemId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            console.log('Response status:', response.status);
            const contentType = response.headers.get('content-type');
            console.log('Content-Type:', contentType);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('❌ HTTP Error:', response.status, errorText);
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            console.log('✅ Server response:', data);

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: data.message,
                    confirmButtonColor: '#2563eb',
                    timer: 2000
                }).then(() => {
                    this.closeModal('editModal');
                    window.location.reload();
                });
            } else {
                if (data.errors) {
                    const errorMessages = Object.entries(data.errors)
                        .map(([field, messages]) => `${field}: ${messages.join(', ')}`)
                        .join('\n');
                    console.error('❌ Validation errors:', errorMessages);
                    this.showError('Validation Error', errorMessages);
                } else {
                    throw new Error(data.message || 'Update failed');
                }
            }
        } catch (error) {
            console.error('❌ Update error:', error);
            this.showError('Error', error.message || 'Failed to update item');
        }
    }

    showBarcodePreview(data) {
        const grid = this.getElement('barcodePreviewGrid');
        const countEl = this.getElement('barcodeCount');
        
        if (!grid || !countEl) return;
        
        countEl.textContent = data.barcodes?.length || 0;
        grid.innerHTML = '';
        
        if (data.barcodes && data.barcodes.length > 0) {
            data.barcodes.forEach((barcodeData, index) => {
                const div = document.createElement('div');
                div.className = 'border border-gray-200 rounded-lg p-3 text-center bg-white';
                div.innerHTML = `
                    <div class="mb-2">
                        <div class="text-xs font-semibold text-gray-600 mb-1">Unit #${index + 1}</div>
                        <div class="text-xs font-mono text-blue-600 mb-2">${barcodeData.serial_number}</div>
                        <div class="barcode-qr" id="qr-${index}"></div>
                    </div>
                    <div class="text-xs font-mono text-gray-700 break-all mt-1">${barcodeData.barcode}</div>
                `;
                grid.appendChild(div);
                
                setTimeout(() => {
                    new QRCode(document.getElementById(`qr-${index}`), {
                        text: barcodeData.barcode,
                        width: 80,
                        height: 80,
                        correctLevel: QRCode.CorrectLevel.H
                    });
                }, 100);
            });
        }
        
        this.openModal('barcodePrintModal');
    }

    printAllBarcodes() {
        console.log('🖨️  Printing', this.generatedBarcodes.length, 'labels with professional layout...');

        const printWindow = window.open('', '_blank');
        
        const barcodeHtml = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Brother QL-1110NWB - ${this.generatedBarcodes.length} Labels</title>
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body { font-family: 'Courier New', monospace; background: #f5f5f5; padding: 20px; }
                    .print-header { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                    .print-header h1 { font-size: 24px; margin-bottom: 5px; }
                    .print-header p { font-size: 14px; opacity: 0.9; }
                    .controls { display: flex; gap: 10px; margin-bottom: 20px; justify-content: center; flex-wrap: wrap; }
                    .btn { padding: 12px 24px; font-size: 14px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
                    .btn-print { background: #10b981; color: white; }
                    .btn-print:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
                    .btn-close { background: #6b7280; color: white; }
                    .btn-close:hover { background: #4b5563; transform: translateY(-2px); }
                    .print-area { background: white; padding: 10px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
                    /* 62mm BROTHER TAPE - 2 COLUMNS × 4.5cm LABELS */
                    .tape-row { display: flex; gap: 0; page-break-inside: avoid; break-inside: avoid; margin-bottom: 2mm; }
                    /* 4.5cm × 4.5cm Label (127pt × 127pt) */
                    .label { width: 127pt; height: 127pt; display: flex; flex-direction: column; align-items: center; justify-content: center; border: 1pt solid #ddd; padding: 4pt; position: relative; background: white; page-break-inside: avoid; break-inside: avoid; flex: 1; }
                    /* QR Code Container (90pt × 90pt) */
                    .qr-container { width: 90pt; height: 90pt; display: flex; align-items: center; justify-content: center; margin-bottom: 4pt; position: relative; }
                    .qr-container canvas { width: 100% !important; height: 100% !important; max-width: 90pt !important; max-height: 90pt !important; }
                    /* Serial Number Text */
                    .serial-text { font-size: 6pt; font-family: 'Courier New', monospace; text-align: center; font-weight: bold; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 115pt; letter-spacing: 0.5pt; }
                    /* ✂ SCISSOR CUT GUIDE LINES ✂ */
                    .cut-lines { position: absolute; inset: 0; pointer-events: none; }
                    /* Vertical Center Cut Line */
                    .cut-vertical { position: absolute; width: 1.5pt; height: 100%; left: 50%; top: 0; background: repeating-linear-gradient(0deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateX(-50%); }
                    /* Horizontal Center Cut Line */
                    .cut-horizontal { position: absolute; height: 1.5pt; width: 100%; top: 50%; left: 0; background: repeating-linear-gradient(90deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateY(-50%); }
                    /* Corner Scissor Indicators */
                    .cut-corner { position: absolute; font-size: 8pt; color: #ff6b6b; font-weight: bold; opacity: 0.6; }
                    .cut-corner.top-left { top: 1pt; left: 1pt; }
                    .cut-corner.bottom-right { bottom: 1pt; right: 1pt; }
                    /* Label Statistics */
                    .label-counter { text-align: center; margin-top: 20px; padding: 15px; background: white; border-radius: 8px; font-size: 12px; color: #666; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
                    .label-counter strong { color: #2563eb; font-size: 16px; font-weight: bold; }
                    .label-counter .spec { display: inline-block; margin: 0 15px; }
                    /* PRINT MODE */
                    @media print {
                        body { padding: 0 !important; margin: 0 !important; background: white !important; }
                        .print-header, .controls, .label-counter { display: none !important; }
                        .print-area { box-shadow: none !important; padding: 0 !important; background: white !important; }
                        .tape-row { display: flex !important; margin-bottom: 0 !important; page-break-inside: avoid; break-inside: avoid; }
                        .label { page-break-inside: avoid; break-inside: avoid; margin: 0 !important; border: 1pt solid #ddd !important; }
                        /* Show cut guides in print */
                        .cut-lines, .cut-vertical, .cut-horizontal, .cut-corner { display: block !important; }
                        .cut-vertical, .cut-horizontal { opacity: 1 !important; }
                    }
                </style>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
            </head>
            <body>
                <!-- HEADER (Hidden in Print) -->
                <div class="print-header">
                    <h1>🖨️ Professional Brother QL-1110NWB Label Print</h1>
                    <p>✂️ 62mm Tape | 2 Columns × 4.5cm Labels | Auto-Cut Guides</p>
                </div>

                <!-- CONTROLS (Hidden in Print) -->
                <div class="controls">
                    <button class="btn btn-print" onclick="window.print()">
                        🖨️ Print All Labels
                    </button>
                    <button class="btn btn-close" onclick="window.close()">
                        ✕ Close
                    </button>
                </div>

                <!-- PRINT AREA -->
                <div class="print-area">
                    ${this.generateTapeLayout()}
                </div>

                <!-- STATISTICS (Hidden in Print) -->
                <div class="label-counter">
                    <div>
                        <strong>${this.generatedBarcodes.length}</strong> Labels
                    </div>
                    <span class="spec">📏 Size: <strong>4.5cm × 4.5cm</strong></span>
                    <span class="spec">📋 Tape: <strong>62mm</strong></span>
                    <span class="spec">📐 Columns: <strong>2</strong></span>
                    <div style="margin-top: 10px; color: #ff6b6b;">
                        ✂️ Dashed lines indicate cut points
                    </div>
                </div>

                <script>
                    const barcodes = ${JSON.stringify(this.generatedBarcodes)};
                    
                    window.onload = function() {
                        console.log('📦 Generating', barcodes.length, 'QR codes for Brother printer...');
                        let generated = 0;
                        
                        barcodes.forEach((data, index) => {
                            try {
                                const container = document.getElementById('qr-' + index);
                                if (container && !container.hasChildNodes()) {
                                    new QRCode(container, {
                                        text: data.barcode,
                                        width: 90,
                                        height: 90,
                                        colorDark: '#000000',
                                        colorLight: '#ffffff',
                                        correctLevel: QRCode.CorrectLevel.H,
                                        margin: 0
                                    });
                                    generated++;
                                }
                            } catch (e) {
                                console.error('Error generating QR', index, e);
                            }
                        });

                        console.log('✅ Generated', generated, 'QR codes');
                        
                        // Auto-print after QR codes are ready
                        setTimeout(() => {
                            window.print();
                        }, 1000);
                    };
                <\/script>
            </body>
            </html>
        `;

        printWindow.document.write(barcodeHtml);
        printWindow.document.close();
    }

    /**
     * Generate 2-column layout with cut guides
     * 62mm width = 2 × 4.5cm labels
     */
    generateTapeLayout() {
        let html = '';
        
        for (let i = 0; i < this.generatedBarcodes.length; i += 2) {
            html += '<div class="tape-row">';
            
            // First label
            html += this.generateLabel(this.generatedBarcodes[i], i);
            
            // Second label
            if (i + 1 < this.generatedBarcodes.length) {
                html += this.generateLabel(this.generatedBarcodes[i + 1], i + 1);
            } else {
                // Empty spacer if odd number
                html += '<div class="label" style="background: #f9f9f9; border: 1pt dashed #ccc;"></div>';
            }
            
            html += '</div>';
        }
        
        return html;
    }

    /**
     * Generate single 4.5cm label with cut guides
     */
    generateLabel(barcode, index) {
        return `
            <div class="label">
                <!-- CUT GUIDE LINES -->
                <div class="cut-lines">
                    <div class="cut-vertical"></div>
                    <div class="cut-horizontal"></div>
                    <div class="cut-corner top-left">✂</div>
                    <div class="cut-corner bottom-right">✂</div>
                </div>
                
                <!-- QR CODE -->
                <div class="qr-container" id="qr-${index}"></div>
                
                <!-- SERIAL NUMBER -->
                <div class="serial-text">${barcode.serial_number}</div>
            </div>
        `;
    }

    // Scanner Functions
    startScanner() {
        if (this.isScanning) return;

        const config = {
            fps: 10,
            qrbox: { width: 300, height: 150 },
            aspectRatio: 1.777778
        };

        this.html5QrCode = new Html5Qrcode("scanner-container");

        this.html5QrCode.start(
            { facingMode: "environment" },
            config,
            (decodedText) => this.onScanSuccess(decodedText),
            () => {}
        ).then(() => {
            this.isScanning = true;
            this.getElement('startBtn').disabled = true;
            this.getElement('stopBtn').disabled = false;
        }).catch(err => {
            this.showError('Camera Error', err.message || err);
        });
    }

    stopScanner() {
        if (!this.isScanning || !this.html5QrCode) return;

        this.html5QrCode.stop().then(() => {
            this.isScanning = false;
            this.getElement('startBtn').disabled = false;
            this.getElement('stopBtn').disabled = true;
            this.html5QrCode = null;
        });
    }

    onScanSuccess(decodedText) {
        const currentTime = Date.now();
        
        if (decodedText === this.lastScannedCode && (currentTime - this.lastScanTime) < this.SCAN_COOLDOWN) {
            return;
        }

        this.lastScannedCode = decodedText;
        this.lastScanTime = currentTime;

        this.lookupItem(decodedText);
    }

    lookupManual() {
        const manualBarcode = this.getElement('manualBarcode');
        if (!manualBarcode) return;

        const barcode = manualBarcode.value.trim();
        if (!barcode) {
            this.showError('Required', 'Please enter a barcode or serial number');
            return;
        }
        this.lookupItem(barcode);
    }

    async lookupItem(identifier) {
        try {
            const response = await fetch(`/inventory/lookup/${encodeURIComponent(identifier)}`);
            const data = await response.json();

            if (data.success) {
                this.closeModal('scannerModal');
                this.displayUnitDetails(data.unit);
            } else {
                this.showError('Not Found', data.message || 'Unit not found');
            }
        } catch (error) {
            this.showError('Error', 'Failed to lookup unit');
        }
    }

    displayUnitDetails(unit) {
        const content = this.getElement('unitDetailsContent');
        if (!content) return;

        let html = `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500">Item Name</label>
                        <p class="text-lg font-semibold text-gray-900">${unit.item_name}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Serial / Barcode</label>
                        <p class="text-lg font-mono font-semibold text-blue-600">${unit.serial_number}</p>
                        <p class="text-sm font-mono text-gray-600">${unit.barcode}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Status</label>
                        <p class="text-lg font-semibold">${unit.condition_text}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500">Location</label>
                        <p class="text-lg text-gray-900">${unit.current_location || 'Office'}</p>
                    </div>

                    ${unit.requires_storage_condition ? `
                        <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg">
                            <label class="text-sm font-medium text-gray-700">Storage Condition</label>
                            <p class="text-lg font-semibold text-blue-700 mt-1">
                                ${unit.storage_condition || 'Required (not specified)'}
                            </p>
                            ${unit.storage_temp_min != null && unit.storage_temp_max != null ? `
                                <p class="text-sm text-gray-600 mt-1">
                                    ${unit.storage_temp_min}°C – ${unit.storage_temp_max}°C
                                </p>
                            ` : ''}
                        </div>
                    ` : ''}
                </div>

                <div class="space-y-4">
                    ${unit.is_box ? `
                        <div class="bg-orange-50 p-3 rounded-lg border border-orange-200">
                            <label class="text-sm font-medium text-gray-700">📦 Box Contents</label>
                            <div class="mt-2">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm text-gray-600">Remaining:</span>
                                    <span class="text-lg font-bold text-gray-900">${unit.remaining_pieces} / ${unit.total_pieces} pcs</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-orange-500 h-2 rounded-full" style="width: ${unit.box_utilization}%"></div>
                                </div>
                            </div>
                            ${!unit.is_box_empty ? `
                                <button onclick="inventoryManager.initiateUnitMovement(${unit.id}, true)" 
                                        class="mt-3 w-full bg-orange-600 hover:bg-orange-700 text-white px-3 py-2 rounded text-sm font-medium">
                                    Remove Items from Box
                                </button>
                            ` : '<p class="text-sm text-red-600 font-semibold mt-2">⚠️ Box is Empty</p>'}
                        </div>
                    ` : ''}
                </div>
            </div>
            
            <div class="flex space-x-3 mt-6 pt-6 border-t border-gray-200">
                <button onclick="inventoryManager.closeModal('unitDetailsModal')" class="flex-1 px-6 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 font-medium">
                    Close
                </button>
                <button onclick="inventoryManager.initiateUnitMovement(${unit.id}, false)" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium">
                    Update Status
                </button>
            </div>
        `;

        content.innerHTML = html;
        this.openModal('unitDetailsModal');
    }

    async viewUnits(itemId) {
        window.location.href = `/inventory/items/${itemId}/units`;
    }

    async deleteItem(itemId) {
        const confirmed = await Swal.fire({
            icon: 'warning',
            title: 'Delete Item Type?',
            text: 'This will delete the item type and all its units.',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        });

        if (confirmed.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/inventory/${itemId}`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                <input type="hidden" name="_method" value="DELETE">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    cleanup() {
        if (this.isScanning) {
            this.stopScanner();
        }
    }
}

// Initialize on DOM ready
let inventoryManager;

document.addEventListener('DOMContentLoaded', () => {
    inventoryManager = new InventoryManager();
    
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            document.querySelectorAll('.table-row').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }

    // Condition filter
    const conditionFilter = document.getElementById('conditionFilter');
    if (conditionFilter) {
        conditionFilter.addEventListener('change', (e) => {
            const condition = e.target.value;
            document.querySelectorAll('.table-row').forEach(row => {
                if (!condition || row.dataset.condition === condition) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});

// Global function declarations for HTML onclick handlers
window.openAddModal = () => inventoryManager.openModal('addModal');
window.closeAddModal = () => {
    inventoryManager.closeModal('addModal');
    inventoryManager.boxContentCounter = 0;
    const form = document.getElementById('addItemForm');
    if (form) form.reset();
    const serialContainer = document.getElementById('serialNumbersContainer');
    if (serialContainer) {
        serialContainer.innerHTML = '<p class="text-sm text-gray-500 text-center py-4">Enter quantity</p>';
    }
    const boxContainer = document.getElementById('boxContentsContainer');
    if (boxContainer) boxContainer.innerHTML = '';
};

window.openScannerModal = () => inventoryManager.openModal('scannerModal');
window.closeScannerModal = () => {
    inventoryManager.stopScanner();
    inventoryManager.closeModal('scannerModal');
};

window.startScanner = () => inventoryManager.startScanner();
window.stopScanner = () => inventoryManager.stopScanner();
window.lookupManual = () => inventoryManager.lookupManual();
window.closeUnitDetailsModal = () => inventoryManager.closeModal('unitDetailsModal');
window.closeBarcodePrintModal = () => inventoryManager.closeModal('barcodePrintModal');
window.printAllBarcodes = () => inventoryManager.printAllBarcodes();
window.viewUnits = (itemId) => inventoryManager.viewUnits(itemId);
window.deleteItem = (itemId) => inventoryManager.deleteItem(itemId);
window.addBoxContent = () => inventoryManager.addBoxContent();
window.removeBoxContent = (id) => inventoryManager.removeBoxContent(id);
window.generateSerialFields = () => inventoryManager.generateSerialFields();

// Edit modal functions
window.openEditModal = async (itemId) => {
    try {
        console.log('🔄 Loading item', itemId);
        
        const response = await fetch(`/inventory/items/${itemId}/edit`);
        if (!response.ok) throw new Error('Failed to load item details');
        
        const data = await response.json();
        const item = data.item;

        console.log('✅ Item loaded:', item);

        // Populate form fields
        document.getElementById('editItemId').value = item.id;
        document.getElementById('editItemName').value = item.name || '';
        document.getElementById('editItemDescription').value = item.description || '';
        document.getElementById('editCategorySelect').value = item.category_id || '';
        document.getElementById('editMinimumStock').value = item.minimum_stock || 0;
        document.getElementById('editUnitSelect').value = item.unit || 'pcs';
        document.getElementById('editLocation').value = item.default_location || '';
        
        // Handle box-specific fields
        if (item.is_box_item) {
            document.getElementById('editBoxSection').classList.remove('hidden');
            document.getElementById('editPiecesPerBox').value = item.pieces_per_box || '';
        } else {
            document.getElementById('editBoxSection').classList.add('hidden');
        }

        // Handle reagent fields
        if (item.requires_lot_number || item.requires_manufacturer || 
            item.requires_expiration || item.requires_storage_condition) {
            document.getElementById('editReagentSection').classList.remove('hidden');
            document.getElementById('editRequiresLotNumber').value = 
                item.requires_lot_number ? '1' : '0';
            document.getElementById('editRequiresManufacturer').value = 
                item.requires_manufacturer ? '1' : '0';
            document.getElementById('editRequiresExpiration').value = 
                item.requires_expiration ? '1' : '0';
            document.getElementById('editRequiresStorageCondition').value = 
                item.requires_storage_condition ? '1' : '0';
        } else {
            document.getElementById('editReagentSection').classList.add('hidden');
        }

        // Show modal
        document.getElementById('editModal').classList.remove('hidden');
        document.getElementById('editModal').classList.add('flex');
        document.body.style.overflow = 'hidden';

        console.log('✅ Edit modal opened');

    } catch (error) {
        console.error('❌ Error loading item:', error);
        inventoryManager.showError('Error', 'Failed to load item details: ' + error.message);
    }
};

window.closeEditModal = () => {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
    document.body.style.overflow = 'auto';
    document.getElementById('editItemForm').reset();
};

// UNIFIED ENTRY POINTS - Replace old functions
window.updateCondition = (barcode) => {
    fetch(`/inventory/lookup/${encodeURIComponent(barcode)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                inventoryManager.initiateUnitMovement(data.unit.id, false);
            }
        })
        .catch(() => inventoryManager.showError('Error', 'Failed to load unit'));
};

window.openBoxRemoval = (unitId) => {
    inventoryManager.initiateUnitMovement(unitId, true);
};

window.showUnitDetails = async (barcode) => {
    try {
        const response = await fetch(`/inventory/lookup/${encodeURIComponent(barcode)}`);
        const data = await response.json();
        if (data.success) {
            inventoryManager.displayUnitDetails(data.unit);
        }
    } catch (error) {
        inventoryManager.showError('Error', 'Failed to load unit details');
    }
};

window.printUnitBarcode = (serialNumber, barcode) => {
    const printWindow = window.open('', '_blank');
    
    const html = `
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Brother Label - ${serialNumber}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Courier New', monospace; background: #f5f5f5; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
                .print-header { position: fixed; top: 0; left: 0; right: 0; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: white; padding: 15px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 100; }
                .print-header h1 { font-size: 18px; margin-bottom: 3px; }
                .print-header p { font-size: 12px; opacity: 0.9; }
                .controls { position: fixed; bottom: 20px; left: 0; right: 0; display: flex; gap: 10px; justify-content: center; z-index: 100; }
                .btn { padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
                .btn-print { background: #10b981; color: white; }
                .btn-print:hover { background: #059669; transform: translateY(-2px); }
                .btn-close { background: #6b7280; color: white; }
                .print-container { margin-top: 80px; margin-bottom: 100px; }
                /* 4.5cm × 4.5cm Label (127pt × 127pt) */
                .label { 
                    width: 127pt; 
                    height: 127pt; 
                    display: flex; 
                    flex-direction: column; 
                    align-items: center; 
                    justify-content: center; 
                    border: 2pt solid #000; 
                    padding: 4pt; 
                    position: relative; 
                    background: white;
                    margin: 0 auto;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                }
                .qr-container { width: 90pt; height: 90pt; display: flex; align-items: center; justify-content: center; margin-bottom: 4pt; }
                .qr-container canvas { width: 100% !important; height: 100% !important; }
                .serial-text { font-size: 6pt; text-align: center; font-weight: bold; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 115pt; }
                .cut-lines { position: absolute; inset: 0; pointer-events: none; }
                .cut-vertical { position: absolute; width: 1.5pt; height: 100%; left: 50%; top: 0; background: repeating-linear-gradient(0deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateX(-50%); }
                .cut-horizontal { position: absolute; height: 1.5pt; width: 100%; top: 50%; left: 0; background: repeating-linear-gradient(90deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateY(-50%); }
                .cut-corner { position: absolute; font-size: 8pt; color: #ff6b6b; font-weight: bold; opacity: 0.6; }
                .cut-corner.top-left { top: 1pt; left: 1pt; }
                .cut-corner.bottom-right { bottom: 1pt; right: 1pt; }
                @media print {
                    body { padding: 0 !important; margin: 0 !important; background: white !important; display: block !important; }
                    .print-header, .controls { display: none !important; }
                    .print-container { margin: 0 !important; }
                    .label { margin: 0 !important; box-shadow: none !important; border: 2pt solid #000 !important; }
                }
            </style>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
        </head>
        <body>
            <div class="print-header">
                <h1>🖨️ Brother QL-1110NWB Single Label</h1>
                <p>${serialNumber}</p>
            </div>

            <div class="print-container">
                <div class="label">
                    <div class="cut-lines">
                        <div class="cut-vertical"></div>
                        <div class="cut-horizontal"></div>
                        <div class="cut-corner top-left">✂</div>
                        <div class="cut-corner bottom-right">✂</div>
                    </div>
                    <div class="qr-container" id="qr-code"></div>
                    <div class="serial-text">${serialNumber}</div>
                </div>
            </div>

            <div class="controls">
                <button class="btn btn-print" onclick="window.print()">🖨️ Print Label</button>
                <button class="btn btn-close" onclick="window.close()">✕ Close</button>
            </div>

            <script>
                window.onload = function() {
                    try {
                        new QRCode(document.getElementById('qr-code'), {
                            text: '${barcode}',
                            width: 90,
                            height: 90,
                            colorDark: '#000000',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.H,
                            margin: 0
                        });
                        console.log('✅ QR code generated');
                        setTimeout(() => window.print(), 500);
                    } catch (e) {
                        console.error('QR generation error:', e);
                    }
                };
            <\/script>
        </body>
        </html>
    `;

    printWindow.document.write(html);
    printWindow.document.close();
};

window.addEventListener('beforeunload', () => {
    if (inventoryManager) {
        inventoryManager.cleanup();
    }
});