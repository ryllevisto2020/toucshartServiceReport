// Professional Add Units Manager - BROTHER QL-1110NWB OPTIMIZED
class AddUnitsManager {
    constructor() {
        this.quantity = 0;
        this.itemId = null;
        this.itemName = null;
        this.initialized = false;
        this.MAX_UNITS = 200;
        this.generatedBarcodes = [];
    }

    initialize() {
        if (this.initialized) return;
        console.log('🔧 Initializing Professional Add Units Manager...');
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.bindQuantityInput());
        } else {
            this.bindQuantityInput();
        }
        
        this.initialized = true;
    }

    bindQuantityInput() {
        console.log('📌 Binding quantity input listener...');
        const quantityInput = document.getElementById('addUnitsQuantity');
        
        if (!quantityInput) {
            console.error('❌ Quantity input not found');
            return;
        }
        
        quantityInput.addEventListener('input', (e) => {
            console.log('📝 Input changed:', e.target.value);
            this.generateSerialFields();
        });
        
        quantityInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstInput = document.querySelector('.serial-input');
                if (firstInput) firstInput.focus();
            }
        });
    }

    open(itemId, itemName) {
        this.itemId = itemId;
        this.itemName = itemName;
        this.quantity = 0;
        this.generatedBarcodes = [];
        
        const modalTitle = document.querySelector('#addUnitsModal .modal-title');
        if (modalTitle) modalTitle.textContent = `Add Units to ${itemName}`;
        
        const quantityInput = document.getElementById('addUnitsQuantity');
        if (quantityInput) quantityInput.value = '';
        
        const container = document.getElementById('serialNumbersContainer');
        if (container) container.innerHTML = this.getEmptyStateHTML();
        
        const form = document.getElementById('addUnitsForm');
        if (form) form.reset();
        
        const modal = document.getElementById('addUnitsModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        
        setTimeout(() => {
            if (quantityInput) quantityInput.focus();
        }, 100);
    }

    close() {
        const modal = document.getElementById('addUnitsModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
        this.resetForm();
    }

    resetForm() {
        this.quantity = 0;
        this.itemId = null;
        this.itemName = null;
        this.generatedBarcodes = [];
        const form = document.getElementById('addUnitsForm');
        if (form) form.reset();
    }

    getEmptyStateHTML() {
        return `
            <div class="text-center py-12">
                <svg class="w-16 h-16 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <p class="text-gray-500 text-sm font-medium">Enter quantity above to generate serial fields</p>
                <p class="text-gray-400 text-xs mt-1">Maximum 200 units per batch</p>
            </div>
        `;
    }

    generateSerialFields() {
        const quantityInput = document.getElementById('addUnitsQuantity');
        if (!quantityInput) return;
        
        const quantity = parseInt(quantityInput.value) || 0;
        const container = document.getElementById('serialNumbersContainer');
        if (!container) return;

        if (quantity < 1) {
            container.innerHTML = this.getEmptyStateHTML();
            return;
        }

        if (quantity > this.MAX_UNITS) {
            container.innerHTML = `
                <div class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">
                    <p class="text-red-700 font-semibold">Quantity Exceeded</p>
                    <p class="text-red-600 text-sm mt-1">Maximum ${this.MAX_UNITS} units allowed</p>
                </div>
            `;
            return;
        }

        this.quantity = quantity;
        container.innerHTML = '';

        let html = `
            <div class="mb-4 flex items-center justify-between p-3 bg-indigo-50 rounded-lg border border-indigo-200">
                <div>
                    <p class="text-sm font-semibold text-indigo-900">Serial Numbers Required</p>
                    <p class="text-xs text-indigo-700 mt-1">Enter unique identifier for each unit</p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold text-indigo-600">${quantity}</p>
                    <p class="text-xs text-indigo-600">units</p>
                </div>
            </div>
            <div class="space-y-2 max-h-[400px] overflow-y-auto" id="serial-inputs-batch">
        `;

        for (let i = 0; i < quantity; i++) {
            html += `
                <div class="serial-input-row flex items-center gap-2 p-2 bg-white border border-indigo-100 rounded-lg hover:bg-indigo-50 transition-all group">
                    <span class="text-xs font-bold text-indigo-600 bg-indigo-100 px-2 py-1 rounded w-12 text-center">${i + 1}</span>
                    <input 
                        type="text" 
                        name="serial_numbers[]" 
                        class="serial-input flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm font-mono"
                        placeholder="Enter serial number" 
                        required
                        autocomplete="off"
                    >
                    <button 
                        type="button" 
                        class="text-gray-400 hover:text-red-500 p-1 opacity-0 group-hover:opacity-100 clear-btn"
                        title="Clear field"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            `;
        }

        html += `</div>`;

        if (quantity > 50) {
            html += `
                <div class="mt-3 p-2 bg-blue-50 border border-blue-200 rounded text-xs text-blue-700">
                    💡 Paste multiple serial numbers from Excel/CSV
                </div>
            `;
        }

        container.innerHTML = html;

        document.querySelectorAll('.clear-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const input = btn.closest('.serial-input-row').querySelector('.serial-input');
                input.value = '';
                input.focus();
            });
        });

        setTimeout(() => {
            const firstInput = container.querySelector('.serial-input');
            if (firstInput) {
                firstInput.focus();
                this.setupPasteHandler();
            }
        }, 50);
    }

    setupPasteHandler() {
        const firstInput = document.querySelector('.serial-input');
        if (!firstInput) return;

        firstInput.addEventListener('paste', (e) => {
            e.preventDefault();
            const pastedText = (e.clipboardData || window.clipboardData).getData('text');
            const lines = pastedText.split(/[\n\r\t,;]+/).filter(line => line.trim());

            const inputs = document.querySelectorAll('.serial-input');
            lines.forEach((line, index) => {
                if (index < inputs.length) {
                    inputs[index].value = line.trim().toUpperCase();
                }
            });

            if (lines.length > 0) {
                inputs[Math.min(lines.length - 1, inputs.length - 1)].focus();
            }
        });
    }

    async submitForm(e) {
        e.preventDefault();

        const serialInputs = document.querySelectorAll('#serialNumbersContainer .serial-input');
        const serialNumbers = [];
        const emptyIndices = [];
        
        serialInputs.forEach((input, index) => {
            const value = input.value.trim().toUpperCase();
            if (value) {
                serialNumbers.push(value);
            } else {
                emptyIndices.push(index + 1);
            }
        });

        if (emptyIndices.length > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Fields',
                html: `<p>Empty fields: ${emptyIndices.join(', ')}</p>`,
                confirmButtonColor: '#3b82f6'
            });
            return;
        }

        const uniqueSerials = new Set(serialNumbers);
        if (uniqueSerials.size !== serialNumbers.length) {
            const duplicates = serialNumbers.filter((item, index) => serialNumbers.indexOf(item) !== index);
            const uniqueDuplicates = [...new Set(duplicates)];
            
            Swal.fire({
                icon: 'error',
                title: 'Duplicate Serial Numbers',
                html: `<p>Duplicates: ${uniqueDuplicates.join(', ')}</p>`,
                confirmButtonColor: '#3b82f6'
            });
            return;
        }

        Swal.fire({
            title: 'Adding Units...',
            html: `<p>Processing ${serialNumbers.length} serial numbers...</p>`,
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const response = await fetch('/inventory/units/add-to-item', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    item_id: this.itemId,
                    serial_numbers: serialNumbers
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Failed to add units');
            }

            this.generatedBarcodes = data.barcodes || [];

            await Swal.fire({
                icon: 'success',
                title: 'Units Added Successfully! 🎉',
                html: `<p><strong>${serialNumbers.length} units</strong> added to <strong>${this.itemName}</strong></p>`,
                confirmButtonText: 'Print Labels',
                confirmButtonColor: '#3b82f6',
                cancelButtonText: 'Done',
                showCancelButton: true,
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    this.printLabels();
                } else {
                    this.close();
                    window.location.reload();
                }
            });

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error Adding Units',
                text: error.message || 'An unexpected error occurred',
                confirmButtonColor: '#ef4444'
            });
        }
    }

    /**
     * PROFESSIONAL BROTHER QL-1110NWB PRINT LAYOUT
     * 62mm tape width = 2 columns × 4.5cm labels with scissor cut guides
     */
    printLabels() {
        console.log('🖨️  Printing', this.generatedBarcodes.length, 'labels...');

        const printWindow = window.open('', '_blank');
        
        const html = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Brother QL-1110NWB - ${this.generatedBarcodes.length} Labels</title>
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body { font-family: 'Courier New', monospace; background: #f5f5f5; padding: 20px; }
                    .print-header { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
                    .print-header h1 { font-size: 24px; margin-bottom: 5px; }
                    .print-header p { font-size: 14px; opacity: 0.9; }
                    .controls { display: flex; gap: 10px; margin-bottom: 20px; justify-content: center; }
                    .btn { padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
                    .btn-print { background: #10b981; color: white; }
                    .btn-print:hover { background: #059669; transform: translateY(-2px); }
                    .btn-close { background: #6b7280; color: white; }
                    .print-area { background: white; padding: 10px; border-radius: 8px; }
                    .tape-row { display: flex; gap: 0; page-break-inside: avoid; margin-bottom: 2mm; }
                    .label { width: 127pt; height: 127pt; display: flex; flex-direction: column; align-items: center; justify-content: center; border: 1pt solid #ddd; padding: 4pt; position: relative; background: white; flex: 1; }
                    .qr-container { width: 90pt; height: 90pt; display: flex; align-items: center; justify-content: center; margin-bottom: 4pt; }
                    .qr-container canvas { width: 100% !important; height: 100% !important; }
                    .serial-text { font-size: 6pt; text-align: center; font-weight: bold; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 115pt; }
                    .cut-lines { position: absolute; inset: 0; pointer-events: none; }
                    .cut-vertical { position: absolute; width: 1.5pt; height: 100%; left: 50%; top: 0; background: repeating-linear-gradient(0deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateX(-50%); }
                    .cut-horizontal { position: absolute; height: 1.5pt; width: 100%; top: 50%; left: 0; background: repeating-linear-gradient(90deg, #ff6b6b 0px, #ff6b6b 4px, transparent 4px, transparent 8px); transform: translateY(-50%); }
                    .cut-corner { position: absolute; font-size: 8pt; color: #ff6b6b; font-weight: bold; opacity: 0.6; }
                    .cut-corner.top-left { top: 1pt; left: 1pt; }
                    .cut-corner.bottom-right { bottom: 1pt; right: 1pt; }
                    .label-counter { text-align: center; margin-top: 20px; padding: 15px; background: white; border-radius: 8px; font-size: 12px; }
                    .label-counter strong { color: #2563eb; font-size: 16px; }
                    @media print {
                        body { padding: 0 !important; margin: 0 !important; background: white !important; }
                        .print-header, .controls, .label-counter { display: none !important; }
                        .print-area { box-shadow: none !important; padding: 0 !important; }
                        .label { margin: 0 !important; }
                    }
                </style>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
            </head>
            <body>
                <div class="print-header">
                    <h1>🖨️ Brother QL-1110NWB Label Print</h1>
                    <p>✂️ 62mm Tape | 2 Columns × 4.5cm Labels | Auto-Cut Guides</p>
                </div>

                <div class="controls">
                    <button class="btn btn-print" onclick="window.print()">🖨️ Print All Labels</button>
                    <button class="btn btn-close" onclick="window.close()">✕ Close</button>
                </div>

                <div class="print-area">
                    ${this.generateTapeLayout()}
                </div>

                <div class="label-counter">
                    <strong>${this.generatedBarcodes.length}</strong> Labels | 62mm Tape | 4.5cm × 4.5cm Each
                </div>

                <script>
                    const barcodes = ${JSON.stringify(this.generatedBarcodes)};
                    window.onload = function() {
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
                                }
                            } catch (e) {
                                console.error('QR error', index, e);
                            }
                        });
                        setTimeout(() => window.print(), 1000);
                    };
                <\/script>
            </body>
            </html>
        `;

        printWindow.document.write(html);
        printWindow.document.close();
    }

    generateTapeLayout() {
        let html = '';
        for (let i = 0; i < this.generatedBarcodes.length; i += 2) {
            html += '<div class="tape-row">';
            html += this.generateLabel(this.generatedBarcodes[i], i);
            if (i + 1 < this.generatedBarcodes.length) {
                html += this.generateLabel(this.generatedBarcodes[i + 1], i + 1);
            } else {
                html += '<div class="label" style="background: #f9f9f9; border: 1pt dashed #ccc;"></div>';
            }
            html += '</div>';
        }
        return html;
    }

    generateLabel(barcode, index) {
        return `
            <div class="label">
                <div class="cut-lines">
                    <div class="cut-vertical"></div>
                    <div class="cut-horizontal"></div>
                    <div class="cut-corner top-left">✂</div>
                    <div class="cut-corner bottom-right">✂</div>
                </div>
                <div class="qr-container" id="qr-${index}"></div>
                <div class="serial-text">${barcode.serial_number}</div>
            </div>
        `;
    }
}

// Initialize
window.addUnitsManager = new AddUnitsManager();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.addUnitsManager.initialize());
} else {
    window.addUnitsManager.initialize();
}

window.openAddUnitsModal = function(itemId, itemName) {
    window.addUnitsManager.open(itemId, itemName);
};

window.closeAddUnitsModal = function() {
    window.addUnitsManager.close();
};