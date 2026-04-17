/**
 * PRINT FUNCTION FOR INVENTORY ITEMS
 * Allows printing all or selected barcodes from table
 * Optimized for Brother QL-1110NWB printer with 29mm × 90mm VERTICAL paper
 * UPDATED: 3 labels stacked vertically (29mm wide × 30mm tall each)
 */

/**
 * Print all units for an item from the table
 * Usage: printAllItemBarcodes(itemId, itemName, quantity)
 */
window.printAllItemBarcodes = async function(itemId, itemName, quantity) {
    try {
        console.log(`📦 Loading ${quantity} barcodes for item: ${itemName}`);
        
        // Fetch all units for this item
        const response = await fetch(`/inventory/items/${itemId}/barcodes`);
        
        if (!response.ok) {
            throw new Error('Failed to load barcodes');
        }

        const data = await response.json();
        
        if (!data.success || !data.barcodes) {
            throw new Error(data.message || 'No barcodes found');
        }

        if (data.barcodes.length === 0) {
            Swal.fire('No Data', 'No barcodes found for this item', 'info');
            return;
        }

        // Open print preview with all barcodes
        openBrotherPrintPreview(data.barcodes, itemName);

    } catch (error) {
        console.error('❌ Error loading barcodes:', error);
        Swal.fire('Error', error.message || 'Failed to load barcodes', 'error');
    }
};

/**
 * Print selected units from a list
 * Usage: printSelectedBarcodes([{serial_number, barcode}, ...])
 */
window.printSelectedBarcodes = function(barcodes) {
    if (!barcodes || barcodes.length === 0) {
        Swal.fire('No Selection', 'Please select at least one item to print', 'warning');
        return;
    }
    openBrotherPrintPreview(barcodes, 'Selected Items');
};

/**
 * MAIN PRINT FUNCTION - Opens Brother-optimized print preview
 * Key Features:
 * - 29mm × 90mm VERTICAL paper (3 labels per cut)
 * - 3 labels stacked vertically
 * - Auto-generated QR codes
 * - Professional layout for Brother QL-1110NWB
 */
function openBrotherPrintPreview(barcodes, title = 'Inventory Labels') {
    console.log(`🖨️ Opening print preview for ${barcodes.length} labels...`);

    const printWindow = window.open('', '_blank', 'width=800,height=1200');
    
    // Generate tape layout
    const tapeLayout = generateTapeLayout(barcodes);

    const printHtml = `
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Labels</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }

        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            background: white;
            font-family: 'Courier New', monospace;
        }

        /* SCREEN VIEW - Hidden in Print */
        .screen-header {
            display: block;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            padding: 15px 20px;
            text-align: center;
            border-bottom: 2px solid #1e40af;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .screen-header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .screen-header .info {
            font-size: 12px;
            opacity: 0.9;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .screen-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            padding: 15px 20px;
            background: #f3f4f6;
            border-bottom: 1px solid #e5e7eb;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-print {
            background: #10b981;
            color: white;
        }

        .btn-print:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-close {
            background: #6b7280;
            color: white;
        }

        .btn-close:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }

        /* PRINT AREA */
        .print-content {
            padding: 0;
            background: white;
            width: 100%;
        }

        /* TAPE ROW - 3 Labels stacked vertically on 29mm × 90mm */
        .tape-row {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-bottom: 0;
            page-break-inside: avoid;
            break-inside: avoid;
            width: 29mm;
            height: 90mm;
            align-items: stretch;
        }

        /* LABEL - 29mm × 30mm (3 per tape vertically) */
        .label {
            width: 29mm;
            height: 30mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1pt solid #999;
            border-top: 2pt solid #999;
            padding: 4pt 3pt 3pt 3pt;
            position: relative;
            background: white;
            page-break-inside: avoid;
            break-inside: avoid;
            flex: 1;
        }

        /* QR Code Container - 45pt × 45pt */
        .qr-container {
            width: 45pt;
            height: 45pt;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2pt;
            position: relative;
        }

        .qr-container canvas {
            width: 100% !important;
            height: 100% !important;
            max-width: 45pt !important;
            max-height: 45pt !important;
        }

        /* Serial Number Text */
        .serial-text {
            font-size: 6pt;
            font-family: 'Courier New', monospace;
            text-align: center;
            font-weight: bold;
            width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 25pt;
            letter-spacing: 0.2pt;
            line-height: 1;
        }

        /* STATISTICS */
        .label-stats {
            display: block;
            text-align: center;
            padding: 20px;
            background: white;
            border-top: 1px solid #e5e7eb;
            margin-top: 20px;
            font-size: 12px;
            color: #666;
        }

        .label-stats strong {
            color: #2563eb;
            font-size: 18px;
            display: block;
            margin-bottom: 10px;
        }

        .label-stats .spec {
            display: inline-block;
            margin: 5px 15px;
        }

        /* CRITICAL: Print Mode */
        @media print {
            html, body {
                width: 29mm;
                height: 90mm;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
            }

            @page {
                size: 29mm 90mm;
                margin: 0 !important;
                padding: 0 !important;
            }

            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 29mm;
                height: 90mm;
            }

            /* Hide ALL screen elements in print */
            .screen-header,
            .screen-controls,
            .label-stats {
                display: none !important;
            }

            /* Print only content */
            .print-content {
                width: 29mm;
                margin: 0 !important;
                padding: 0 !important;
            }

            .tape-row {
                display: flex !important;
                flex-direction: column !important;
                margin: 0 !important;
                padding: 0 !important;
                page-break-inside: avoid;
                break-inside: avoid;
                width: 29mm !important;
                height: 90mm !important;
            }

            .label {
                width: 29mm !important;
                height: 30mm !important;
                margin: 0 !important;
                padding: 3pt 2pt 2pt 2pt !important;
                border: 1pt solid #000 !important;
                border-top: 2pt solid #000 !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .qr-container {
                width: 40pt !important;
                height: 40pt !important;
                margin: 1pt 0 !important;
            }

            .serial-text {
                font-size: 5pt !important;
            }

            /* Remove any background colors in print */
            * {
                background: white !important;
                color: black !important;
            }
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
</head>
<body>
    <!-- SCREEN VIEW HEADER (Hidden in Print) -->
    <div class="screen-header">
        <h1>🖨️ Brother QL-1110NWB Label Printer</h1>
        <div class="info">
            <span>📋 ${barcodes.length} Labels</span>
            <span>📏 29mm × 90mm (Vertical)</span>
            <span>📑 3 Labels Per Cut</span>
        </div>
    </div>

    <!-- SCREEN CONTROLS (Hidden in Print) -->
    <div class="screen-controls">
        <button class="btn btn-print" onclick="window.print(); return false;">
            🖨️ Print All Labels
        </button>
        <button class="btn btn-close" onclick="window.close(); return false;">
            ✕ Close
        </button>
    </div>

    <!-- PRINT CONTENT -->
    <div class="print-content">
        ${tapeLayout}
    </div>

    <!-- STATISTICS (Hidden in Print) -->
    <div class="label-stats">
        <strong>${barcodes.length} Labels Ready</strong>
        <div class="spec">Size: <strong>29mm × 90mm</strong> (Vertical)</div>
        <div class="spec">Per Cut: <strong>3 Labels</strong></div>
        <div style="margin-top: 10px; color: #666; font-size: 11px;">
            ⚠️ Print tip: Select 'Brother QL-1110NWB' printer, 29mm × 90mm paper, auto-cut enabled. 3 labels per cut, stacked vertically.
        </div>
    </div>

    <script>
        const barcodes = ${JSON.stringify(barcodes)};
        
        window.onload = function() {
            console.log('📦 Generating QR codes for', barcodes.length, 'labels...');
            let generated = 0;
            
            barcodes.forEach((data, index) => {
                try {
                    const container = document.getElementById('qr-' + index);
                    if (container && !container.hasChildNodes()) {
                        new QRCode(container, {
                            text: data.barcode,
                            width: 35,
                            height: 35,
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
        };
    <\/script>
</body>
</html>
    `;

    printWindow.document.write(printHtml);
    printWindow.document.close();

    console.log('✅ Print preview opened');
}

/**
 * Generate tape layout - 3 labels stacked VERTICALLY (29mm × 90mm)
 */
function generateTapeLayout(barcodes) {
    let html = '';
    
    for (let i = 0; i < barcodes.length; i += 3) {
        html += '<div class="tape-row">';
        
        // Add up to 3 labels stacked vertically
        for (let j = 0; j < 3; j++) {
            if (i + j < barcodes.length) {
                html += generateLabel(barcodes[i + j], i + j);
            } else {
                html += '<div class="label" style="background: #f0f0f0; border: 1pt dashed #999;"></div>';
            }
        }
        
        html += '</div>';
    }
    
    return html;
}

/**
 * Generate single label with QR
 */
function generateLabel(barcode, index) {
    return `
        <div class="label">
            <div class="qr-container" id="qr-${index}"></div>
            <div class="serial-text">${barcode.serial_number}</div>
        </div>
    `;
}