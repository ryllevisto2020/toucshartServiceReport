/**
 * AUTO-GENERATE SERIAL NUMBERS - SEQUENTIAL WITH PREFIX
 * Integrated into Add Item Modal
 */

class AutoSerialGeneratorPrefix {
    constructor() {
        this.lastBaseSerial = '';
    }

    /**
     * Generate sequential serials with prefix format: BASE-001, BASE-002, etc.
     * Example: 6128612316 → 6128612316-001, 6128612316-002, 6128612316-003...
     */
    generate(baseBarcode, quantity) {
        if (!baseBarcode || quantity < 1) {
            return { success: false, error: 'Invalid input' };
        }

        const cleanBase = baseBarcode.trim().toUpperCase();
        const serials = [];

        try {
            for (let i = 1; i <= quantity; i++) {
                const counter = i.toString().padStart(3, '0');
                serials.push(`${cleanBase}-${counter}`);
            }

            return {
                success: true,
                serials: serials,
                baseBarcode: cleanBase,
                quantity: quantity,
                preview: serials.slice(0, 5) // First 5 for preview
            };
        } catch (error) {
            return { success: false, error: error.message };
        }
    }
}

// Global instance
const autoSerialGen = new AutoSerialGeneratorPrefix();

/**
 * Initialize for ADD ITEM Modal (inventory.store)
 */
function initAutoGenerateForAddItem() {
    console.log('🔧 Initializing Auto-Generate for ADD ITEM modal...');

    // Wait for the modal to exist
    const observer = new MutationObserver(() => {
        const serialSection = document.getElementById('serialNumbersContainer');
        if (serialSection && !serialSection.dataset.autoInitialized) {
            console.log('✅ Serial section found, adding button');
            addAutoGenerateButtonToAddItem();
            serialSection.dataset.autoInitialized = 'true';
            observer.disconnect();
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
}

/**
 * Add button to ADD ITEM modal
 */
function addAutoGenerateButtonToAddItem() {
    const serialSection = document.getElementById('serialNumbersContainer');
    if (!serialSection || serialSection.querySelector('#autoGenBtnAddItem')) {
        return; // Already added
    }

    const buttonHtml = `
        <div id="autoGenBtnContainer" class="mb-4 flex gap-2">
            <button type="button" id="autoGenBtnAddItem" class="flex-1 bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white px-4 py-3 rounded-lg font-medium transition-all shadow-md flex items-center justify-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span>⚡ Auto-Generate Serials</span>
            </button>
            <div class="text-xs bg-purple-50 border border-purple-200 rounded px-3 py-3 flex items-center text-purple-900">
                <svg class="w-4 h-4 mr-1.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
                <span><strong>Format:</strong> BASE-001, BASE-002...</span>
            </div>
        </div>
    `;

    serialSection.insertAdjacentHTML('beforebegin', buttonHtml);

    // Bind click event
    document.getElementById('autoGenBtnAddItem').addEventListener('click', () => {
        showAutoGenModalForAddItem();
    });

    console.log('✅ Auto-generate button added to ADD ITEM modal');
}

/**
 * Modal for ADD ITEM auto-generate
 */
function showAutoGenModalForAddItem() {
    const quantityInput = document.getElementById('quantity');
    const currentQty = parseInt(quantityInput?.value || 0);

    Swal.fire({
        title: '⚡ Auto-Generate Serial Numbers',
        html: `
            <div class="text-left space-y-4">
                <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border-2 border-purple-200 p-4 rounded-lg">
                    <div class="flex items-start space-x-3">
                        <svg class="w-6 h-6 text-purple-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <div>
                            <p class="font-semibold text-purple-900">Quick & Easy Bulk Generation</p>
                            <p class="text-sm text-purple-800 mt-1">Enter your base barcode, and we'll generate <strong>${currentQty} unique sequential serials</strong> automatically.</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-900 mb-2">🏷️ Base Barcode/Serial Number *</label>
                    <input 
                        type="text" 
                        id="baseSerialAddItem" 
                        class="swal2-input w-full text-lg font-mono font-bold tracking-wide" 
                        placeholder="e.g., 6128612316 or ABC123"
                        autocomplete="off"
                    >
                    <p class="text-xs text-gray-600 mt-2">
                        💡 <strong>Example:</strong> If you enter <code class="bg-gray-100 px-2 py-1 rounded">6128612316</code>, it will generate:
                    </p>
                    <div class="mt-2 bg-gray-50 border border-gray-300 p-3 rounded font-mono text-xs text-gray-700 space-y-1">
                        <div><span class="text-purple-600 font-bold">6128612316-001</span> <span class="text-gray-500">#1</span></div>
                        <div><span class="text-purple-600 font-bold">6128612316-002</span> <span class="text-gray-500">#2</span></div>
                        <div><span class="text-purple-600 font-bold">6128612316-003</span> <span class="text-gray-500">#3</span></div>
                        <div class="text-center text-gray-500">...</div>
                        <div><span class="text-purple-600 font-bold">6128612316-${currentQty.toString().padStart(3, '0')}</span> <span class="text-gray-500">#${currentQty}</span></div>
                    </div>
                </div>

                <div id="previewBox" class="hidden bg-blue-50 border-2 border-blue-200 p-4 rounded-lg">
                    <p class="text-sm font-semibold text-blue-900 mb-3">📌 Live Preview (First 5):</p>
                    <div class="space-y-1.5">
                        <div id="previewList"></div>
                    </div>
                </div>

                <div class="bg-amber-50 border-2 border-amber-200 p-4 rounded-lg">
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-amber-900">Will fill all <strong>${currentQty} serial input fields</strong></p>
                            <p class="text-xs text-amber-800 mt-1">Make sure you've entered the quantity above before using this feature.</p>
                        </div>
                    </div>
                </div>
            </div>
        `,
        width: 700,
        showCancelButton: true,
        confirmButtonText: '✅ Generate & Fill All',
        confirmButtonColor: '#a855f7',
        cancelButtonText: 'Cancel',
        didOpen: () => {
            const baseInput = document.getElementById('baseSerialAddItem');
            baseInput.focus();

            // Live preview
            baseInput.addEventListener('input', (e) => {
                updatePreviewAddItem(e.target.value, currentQty);
            });
        },
        preConfirm: () => {
            const baseSerial = document.getElementById('baseSerialAddItem').value.trim();

            if (!baseSerial) {
                Swal.showValidationMessage('Please enter a base barcode/serial number');
                return false;
            }

            if (currentQty < 1) {
                Swal.showValidationMessage('Please enter quantity first in the form above');
                return false;
            }

            return baseSerial;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            applyAutoGeneratedSerialsAddItem(result.value, currentQty);
        }
    });
}

/**
 * Update live preview for ADD ITEM
 */
function updatePreviewAddItem(baseInput, quantity) {
    if (!baseInput || baseInput.trim() === '') {
        document.getElementById('previewBox').classList.add('hidden');
        return;
    }

    const result = autoSerialGen.generate(baseInput, Math.min(quantity, 5));

    if (result.success) {
        const previewList = document.getElementById('previewList');
        previewList.innerHTML = result.preview.map((serial, i) => `
            <div class="flex items-center space-x-2 text-sm font-mono">
                <span class="text-gray-500 w-8 text-right">#${i + 1}</span>
                <span class="text-purple-600 font-bold flex-1">${serial}</span>
                <span class="text-gray-400 text-xs">✓</span>
            </div>
        `).join('');

        document.getElementById('previewBox').classList.remove('hidden');
    }
}

/**
 * Apply generated serials to ADD ITEM form
 */function applyAutoGeneratedSerialsAddItem(baseSerial, quantity) {
    const result = autoSerialGen.generate(baseSerial, quantity);

    if (!result.success) {
        Swal.fire('Error', result.error, 'error');
        return;
    }

    // FIX: Updated selector to match the actual HTML structure in addModal
    const inputs = document.querySelectorAll('#serialNumbersContainer input[name="serial_numbers[]"]');

    console.log('Found inputs:', inputs.length); // Debug log
    console.log('Expected quantity:', quantity); // Debug log

    if (inputs.length === 0) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            html: `
                <div class="text-left space-y-3">
                    <p><strong>Serial input fields not found.</strong></p>
                    <p class="text-sm text-gray-600">Make sure you:</p>
                    <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                        <li>Entered a <strong>quantity</strong> in the "Number of Units" field</li>
                        <li>Pressed <strong>Enter</strong> or clicked outside that field</li>
                        <li>Wait for the serial number fields to appear</li>
                    </ul>
                    <p class="text-xs text-gray-500 mt-3">If fields don't appear, try refreshing and entering quantity again.</p>
                </div>
            `
        });
        return;
    }

    if (inputs.length !== quantity) {
        Swal.fire({
            icon: 'error',
            title: 'Quantity Mismatch',
            html: `
                <div class="text-left">
                    <p>Found <strong>${inputs.length} fields</strong> but expected <strong>${quantity} fields</strong></p>
                    <p class="text-sm text-gray-600 mt-2">Please correct the quantity value and try again.</p>
                </div>
            `
        });
        return;
    }

    // Fill all inputs
    inputs.forEach((input, index) => {
        input.value = result.serials[index];
        input.classList.add('bg-purple-50', 'border-purple-300');
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    console.log('✅ Filled', quantity, 'serial numbers');

    // Show success
    Swal.fire({
        icon: 'success',
        title: 'Perfect! ⚡',
        html: `
            <div class="text-left space-y-4">
                <div class="bg-green-50 border-2 border-green-200 p-4 rounded-lg">
                    <p class="text-green-900 font-semibold">
                        ✓ Successfully generated and filled <strong>${quantity} serial numbers</strong>
                    </p>
                </div>
                <div class="bg-gray-50 border border-gray-300 p-3 rounded max-h-48 overflow-y-auto">
                    <p class="text-xs font-semibold text-gray-700 mb-2">📋 Generated Serials:</p>
                    <div class="space-y-1">
                        ${result.preview.map((s, i) => `
                            <div class="text-xs font-mono text-gray-700">
                                <span class="text-gray-500">#${i + 1}</span>
                                <span class="text-purple-600 font-bold ml-2">${s}</span>
                            </div>
                        `).join('')}
                        ${quantity > 5 ? `
                            <div class="text-xs text-gray-500 italic mt-2 pt-2 border-t border-gray-200">
                                ... and ${quantity - 5} more items
                            </div>
                        ` : ''}
                    </div>
                </div>
                <p class="text-xs text-gray-600 text-center">All fields are ready! You can now submit the form.</p>
            </div>
        `,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'Done!'
    });
}
function generateSerialFields() {
    const quantity = parseInt(document.getElementById('quantity')?.value || 0);
    const container = document.getElementById('serialNumbersContainer');
    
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
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg font-mono text-sm focus:ring-2 focus:ring-indigo-500">
            </div>
        `;
        container.appendChild(div);
    }

    console.log('✅ Generated', quantity, 'serial input fields');
}

/**
 * Initialize for ADD UNITS Modal (addunit.js)
 */
function initAutoGenerateForAddUnits() {
    console.log('🔧 Initializing Auto-Generate for ADD UNITS modal...');

    const observer = new MutationObserver(() => {
        const serialContainer = document.getElementById('serialNumbersContainer');
        if (serialContainer && !serialContainer.dataset.autoInitializedUnits) {
            console.log('✅ Serial container found in ADD UNITS, adding button');
            addAutoGenerateButtonToAddUnits();
            serialContainer.dataset.autoInitializedUnits = 'true';
            observer.disconnect();
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
}

/**
 * Add button to ADD UNITS modal
 */
function addAutoGenerateButtonToAddUnits() {
    const serialContainer = document.getElementById('serialNumbersContainer');
    if (!serialContainer || serialContainer.querySelector('#autoGenBtnAddUnits')) {
        return;
    }

    const parentDiv = serialContainer.parentElement;
    const buttonHtml = `
        <div id="autoGenBtnContainerUnits" class="mb-4 flex gap-2">
            <button type="button" id="autoGenBtnAddUnits" class="flex-1 bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white px-4 py-3 rounded-lg font-medium transition-all shadow-md flex items-center justify-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span>⚡ Auto-Generate Serials</span>
            </button>
            <div class="text-xs bg-purple-50 border border-purple-200 rounded px-3 py-3 flex items-center text-purple-900">
                <svg class="w-4 h-4 mr-1.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
                <span><strong>Format:</strong> BASE-001, BASE-002...</span>
            </div>
        </div>
    `;

    parentDiv.insertBefore(
        (() => {
            const div = document.createElement('div');
            div.innerHTML = buttonHtml;
            return div.firstElementChild;
        })(),
        serialContainer
    );

    document.getElementById('autoGenBtnAddUnits').addEventListener('click', () => {
        showAutoGenModalForAddUnits();
    });

    console.log('✅ Auto-generate button added to ADD UNITS modal');
}

/**
 * Modal for ADD UNITS auto-generate
 */
function showAutoGenModalForAddUnits() {
    const quantityInput = document.getElementById('addUnitsQuantity');
    const currentQty = parseInt(quantityInput?.value || 0);

    if (currentQty < 1) {
        Swal.fire('Error', 'Please enter quantity first', 'error');
        return;
    }

    Swal.fire({
        title: '⚡ Auto-Generate Serial Numbers',
        html: `
            <div class="text-left space-y-4">
                <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border-2 border-purple-200 p-4 rounded-lg">
                    <div class="flex items-start space-x-3">
                        <svg class="w-6 h-6 text-purple-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <div>
                            <p class="font-semibold text-purple-900">Quick & Easy Bulk Generation</p>
                            <p class="text-sm text-purple-800 mt-1">Enter your base barcode, and we'll generate <strong>${currentQty} unique sequential serials</strong> automatically.</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-900 mb-2">🏷️ Base Barcode/Serial Number *</label>
                    <input 
                        type="text" 
                        id="baseSerialAddUnits" 
                        class="swal2-input w-full text-lg font-mono font-bold tracking-wide" 
                        placeholder="e.g., 6128612316 or ABC123"
                        autocomplete="off"
                    >
                    <p class="text-xs text-gray-600 mt-2">
                        💡 <strong>Example:</strong> If you enter <code class="bg-gray-100 px-2 py-1 rounded">6128612316</code>, it will generate:
                    </p>
                    <div class="mt-2 bg-gray-50 border border-gray-300 p-3 rounded font-mono text-xs text-gray-700 space-y-1">
                        <div><span class="text-purple-600 font-bold">6128612316-001</span> <span class="text-gray-500">#1</span></div>
                        <div><span class="text-purple-600 font-bold">6128612316-002</span> <span class="text-gray-500">#2</span></div>
                        <div><span class="text-purple-600 font-bold">6128612316-003</span> <span class="text-gray-500">#3</span></div>
                        <div class="text-center text-gray-500">...</div>
                        <div><span class="text-purple-600 font-bold">6128612316-${currentQty.toString().padStart(3, '0')}</span> <span class="text-gray-500">#${currentQty}</span></div>
                    </div>
                </div>

                <div id="previewBoxUnits" class="hidden bg-blue-50 border-2 border-blue-200 p-4 rounded-lg">
                    <p class="text-sm font-semibold text-blue-900 mb-3">📌 Live Preview (First 5):</p>
                    <div class="space-y-1.5">
                        <div id="previewListUnits"></div>
                    </div>
                </div>

                <div class="bg-amber-50 border-2 border-amber-200 p-4 rounded-lg">
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-amber-900">Will fill all <strong>${currentQty} serial input fields</strong></p>
                            <p class="text-xs text-amber-800 mt-1">All fields will be populated with unique sequential numbers.</p>
                        </div>
                    </div>
                </div>
            </div>
        `,
        width: 700,
        showCancelButton: true,
        confirmButtonText: '✅ Generate & Fill All',
        confirmButtonColor: '#a855f7',
        cancelButtonText: 'Cancel',
        didOpen: () => {
            const baseInput = document.getElementById('baseSerialAddUnits');
            baseInput.focus();

            baseInput.addEventListener('input', (e) => {
                updatePreviewAddUnits(e.target.value, currentQty);
            });
        },
        preConfirm: () => {
            const baseSerial = document.getElementById('baseSerialAddUnits').value.trim();

            if (!baseSerial) {
                Swal.showValidationMessage('Please enter a base barcode/serial number');
                return false;
            }

            return baseSerial;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            applyAutoGeneratedSerialsAddUnits(result.value, currentQty);
        }
    });
}

/**
 * Update live preview for ADD UNITS
 */
function updatePreviewAddUnits(baseInput, quantity) {
    if (!baseInput || baseInput.trim() === '') {
        document.getElementById('previewBoxUnits').classList.add('hidden');
        return;
    }

    const result = autoSerialGen.generate(baseInput, Math.min(quantity, 5));

    if (result.success) {
        const previewList = document.getElementById('previewListUnits');
        previewList.innerHTML = result.preview.map((serial, i) => `
            <div class="flex items-center space-x-2 text-sm font-mono">
                <span class="text-gray-500 w-8 text-right">#${i + 1}</span>
                <span class="text-purple-600 font-bold flex-1">${serial}</span>
                <span class="text-gray-400 text-xs">✓</span>
            </div>
        `).join('');

        document.getElementById('previewBoxUnits').classList.remove('hidden');
    }
}

/**
 * Apply generated serials to ADD UNITS form
 */
function applyAutoGeneratedSerialsAddUnits(baseSerial, quantity) {
    const result = autoSerialGen.generate(baseSerial, quantity);

    if (!result.success) {
        Swal.fire('Error', result.error, 'error');
        return;
    }

    const inputs = document.querySelectorAll('#serialNumbersContainer .serial-input');

    if (inputs.length === 0) {
        Swal.fire('Error', 'Serial input fields not found. Please enter quantity first.', 'error');
        return;
    }

    if (inputs.length !== quantity) {
        Swal.fire('Error', `Found ${inputs.length} fields but expected ${quantity}. Please correct the quantity.`, 'error');
        return;
    }

    inputs.forEach((input, index) => {
        input.value = result.serials[index];
        input.classList.add('bg-purple-50', 'border-purple-300');
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    console.log('✅ Filled', quantity, 'serial numbers for ADD UNITS');

    Swal.fire({
        icon: 'success',
        title: 'Perfect! ⚡',
        html: `
            <div class="text-left space-y-4">
                <div class="bg-green-50 border-2 border-green-200 p-4 rounded-lg">
                    <p class="text-green-900 font-semibold">
                        ✓ Successfully generated and filled <strong>${quantity} serial numbers</strong>
                    </p>
                </div>
                <div class="bg-gray-50 border border-gray-300 p-3 rounded max-h-48 overflow-y-auto">
                    <p class="text-xs font-semibold text-gray-700 mb-2">📋 Generated Serials:</p>
                    <div class="space-y-1">
                        ${result.preview.map((s, i) => `
                            <div class="text-xs font-mono text-gray-700">
                                <span class="text-gray-500">#${i + 1}</span>
                                <span class="text-purple-600 font-bold ml-2">${s}</span>
                            </div>
                        `).join('')}
                        ${quantity > 5 ? `
                            <div class="text-xs text-gray-500 italic mt-2 pt-2 border-t border-gray-200">
                                ... and ${quantity - 5} more items
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'Done!'
    });
}

/**
 * Global initialization
 */
function initAutoSerialGenerators() {
    console.log('🚀 Initializing Auto-Serial Generators for both modals...');
    
    // For ADD ITEM modal
    initAutoGenerateForAddItem();
    
    // For ADD UNITS modal
    initAutoGenerateForAddUnits();
}

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAutoSerialGenerators);
} else {
    initAutoSerialGenerators();
}