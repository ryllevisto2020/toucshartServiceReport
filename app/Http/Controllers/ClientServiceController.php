<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ServiceRecord;
use App\Models\Machine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientServiceController extends Controller
{
    /**
     * Display service report history for the authenticated client
     */
    public function history(Request $request)
    {
        // Make sure user is authenticated with hospital guard
        if (!Auth::guard('hospital')->check()) {
            return redirect()->route('client.login');
        }
        
        $user = Auth::guard('hospital')->user();
        
        // Get all machines for this client to use in filters
        $clientMachines = Machine::where('client_location', $user->client_name)->get();
        $machineIds = $clientMachines->pluck('id')->toArray();
        
        // Base query - ONLY show records for this client's machines
        $query = ServiceRecord::with(['machine'])
            ->whereIn('machine_id', $machineIds);
        
        // Apply filters
        if ($request->filled('serial_number')) {
            $query->whereHas('machine', function($q) use ($request) {
                $q->where('serial_number', 'like', '%' . $request->serial_number . '%');
            });
        }
        
        if ($request->filled('service_type')) {
            $query->whereJsonContains('service_type', $request->service_type);
        }
        
        if ($request->filled('date_from')) {
            $query->where('service_date', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->where('service_date', '<=', $request->date_to);
        }
        
        if ($request->filled('service_engineer')) {
            $query->where('service_engineer', 'like', '%' . $request->service_engineer . '%');
        }
        
        if ($request->filled('equipment_status')) {
            $query->where('equipment_status', $request->equipment_status);
        }
        
        if ($request->filled('problem')) {
            $search = $request->problem;
            $query->where(function($q) use ($search) {
                $q->where('root_cause_findings', 'like', "%{$search}%")
                  ->orWhere('action_taken', 'like', "%{$search}%")
                  ->orWhere('recommendations', 'like', "%{$search}%");
            });
        }
        
        // Get paginated results
        $serviceRecords = $query->orderBy('service_date', 'desc')->paginate(15)->withQueryString();
        
        // Get statistics for this client only
        $totalServices = ServiceRecord::whereIn('machine_id', $machineIds)->count();
        $monthlyServices = ServiceRecord::whereIn('machine_id', $machineIds)
            ->whereMonth('service_date', now()->month)
            ->whereYear('service_date', now()->year)
            ->count();
        $activeEngineers = ServiceRecord::whereIn('machine_id', $machineIds)
            ->distinct('service_engineer')
            ->count('service_engineer');
        
        // Get unique values for filters
        $serialNumbers = Machine::where('client_location', $user->client_name)
            ->whereNotNull('serial_number')
            ->pluck('serial_number')
            ->unique()
            ->values()
            ->toArray();
        
        $engineers = ServiceRecord::whereIn('machine_id', $machineIds)
            ->whereNotNull('service_engineer')
            ->distinct('service_engineer')
            ->pluck('service_engineer')
            ->toArray();
        
        $stats = [
            'total' => $totalServices,
            'monthly' => $monthlyServices,
            'engineers' => $activeEngineers,
            'avg_resolution' => '2.3 hrs' // This could be calculated from actual data
        ];
        
        return view('clientservice.history', compact(
            'serviceRecords', 
            'user', 
            'stats',
            'serialNumbers',
            'engineers'
        ));
    }

    /**
     * Get service record details for modal
     */
    public function details($id)
    {
        try {
            $user = Auth::guard('hospital')->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }
            
            // Get service record and verify it belongs to this client
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            
            // Security check - verify this machine belongs to the client
            if ($serviceRecord->machine->client_location !== $user->client_name) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to this record'
                ], 403);
            }
            
            // Generate the HTML content for the modal
            $html = $this->generateServiceDetailsHtml($serviceRecord);
            
            return response()->json([
                'success' => true,
                'html' => $html,
                'record' => $serviceRecord
            ]);
        } catch (\Exception $e) {
            \Log::error('Client service details error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Service record not found'
            ], 404);
        }
    }

    /**
     * Print single service report
     */
    public function printServiceReport($id)
    {
        try {
            $user = Auth::guard('hospital')->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }
            
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            
            // Security check
            if ($serviceRecord->machine->client_location !== $user->client_name) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to this record'
                ], 403);
            }
            
            return response()->json([
                'success' => true,
                'record' => $serviceRecord,
                'print_html' => $this->generatePrintHtml($serviceRecord)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found'
            ], 404);
        }
    }

    /**
     * Print multiple filtered reports
     */
    public function printReports(Request $request)
    {
        try {
            $user = Auth::guard('hospital')->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }
            
            $serviceRecords = $this->getFilteredServiceRecords($request, $user)->get();
            
            return response()->json([
                'success' => true,
                'records' => $serviceRecords,
                'print_html' => $this->generateMultipleReportsHtml($serviceRecords)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate reports'
            ], 500);
        }
    }

    /**
     * Export filtered reports as CSV
     */
    public function exportReports(Request $request)
    {
        try {
            $user = Auth::guard('hospital')->user();
            
            if (!$user) {
                return redirect()->route('client.login');
            }
            
            $serviceRecords = $this->getFilteredServiceRecords($request, $user)->get();

            $headers = [
                'Service Date',
                'Machine Name',
                'Model',
                'Serial Number',
                'Service Type',
                'Engineer',
                'Equipment Status',
                'Root Cause',
                'Action Taken',
                'Recommendations'
            ];

            $csvContent = implode(',', $headers) . "\n";

            foreach ($serviceRecords as $record) {
                $serviceTypes = is_array($record->service_type) 
                    ? implode(';', $record->service_type) 
                    : $record->service_type;

                $row = [
                    $record->service_date ? $record->service_date->format('Y-m-d') : '',
                    $record->machine ? $record->machine->name : '',
                    $record->machine ? $record->machine->model : '',
                    $record->machine ? $record->machine->serial_number : '',
                    $serviceTypes,
                    $record->service_engineer ?: '',
                    $record->equipment_status ?: '',
                    $record->root_cause_findings ?: '',
                    $record->action_taken ?: '',
                    $record->recommendations ?: ''
                ];
                
                $csvContent .= implode(',', array_map(function($field) {
                    return '"' . str_replace('"', '""', $field) . '"';
                }, $row)) . "\n";
            }

            $filename = 'service-reports-' . $user->client_name . '-' . now()->format('Y-m-d') . '.csv';

            return response($csvContent)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
                
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to export reports: ' . $e->getMessage());
        }
    }

    /**
     * Helper method to get filtered service records query for client
     */
    private function getFilteredServiceRecords(Request $request, $user)
    {
        // Get machines for this client
        $machineIds = Machine::where('client_location', $user->client_name)->pluck('id')->toArray();
        
        return ServiceRecord::with(['machine'])
            ->whereIn('machine_id', $machineIds)
            ->when($request->filled('serial_number'), function($q) use ($request) {
                $q->whereHas('machine', function($query) use ($request) {
                    $query->where('serial_number', 'like', '%' . $request->serial_number . '%');
                });
            })
            ->when($request->filled('service_type'), function($q) use ($request) {
                $q->whereJsonContains('service_type', $request->service_type);
            })
            ->when($request->filled('date_from'), function($q) use ($request) {
                $q->where('service_date', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function($q) use ($request) {
                $q->where('service_date', '<=', $request->date_to);
            })
            ->when($request->filled('service_engineer'), function($q) use ($request) {
                $q->where('service_engineer', 'like', '%' . $request->service_engineer . '%');
            })
            ->when($request->filled('equipment_status'), function($q) use ($request) {
                $q->where('equipment_status', $request->equipment_status);
            })
            ->when($request->filled('problem'), function($q) use ($request) {
                $search = $request->problem;
                $q->where(function($query) use ($search) {
                    $query->where('root_cause_findings', 'like', "%{$search}%")
                          ->orWhere('action_taken', 'like', "%{$search}%")
                          ->orWhere('recommendations', 'like', "%{$search}%");
                });
            })
            ->orderBy('service_date', 'desc');
    }

    /**
     * Generate HTML for service details modal
     */
    private function generateServiceDetailsHtml($serviceRecord)
    {
        $serviceTypes = is_array($serviceRecord->service_type) 
            ? implode(', ', $serviceRecord->service_type)
            : $serviceRecord->service_type;

        $partsHtml = '';
        if (!empty($serviceRecord->parts_replaced)) {
            $partsHtml = '<div class="mt-4"><h4 class="font-semibold text-gray-900 mb-2">Parts Replaced:</h4><ul class="list-disc list-inside">';
            foreach ($serviceRecord->parts_replaced as $part) {
                $partsHtml .= "<li>Qty: {$part['qty']} - {$part['particulars']} (SI/DR#: {$part['si_dr_no']})</li>";
            }
            $partsHtml .= '</ul></div>';
        }

        // Generate image sections
        $beforeImagesHtml = $this->generateImagesSectionHtml($serviceRecord->before_images, 'Before Service');
        $afterImagesHtml = $this->generateImagesSectionHtml($serviceRecord->after_images, 'After Service');
        $serviceImagesHtml = $this->generateImagesSectionHtml($serviceRecord->service_images, 'Service Process');
        $calibrationImagesHtml = $this->generateImagesSectionHtml($serviceRecord->calibration_images, 'Calibration');

        // Signature section
        $signatureHtml = '';
        if ($serviceRecord->medtech_signature) {
            try {
                if (Storage::disk('public')->exists($serviceRecord->medtech_signature)) {
                    $signatureUrl = Storage::url($serviceRecord->medtech_signature);
                    $signatureHtml = "
                    <div class='mt-4'>
                        <h4 class='font-semibold text-gray-900 mb-2'>MedTech Signature:</h4>
                        <div class='border border-gray-300 rounded p-2 bg-white inline-block'>
                            <img src='{$signatureUrl}' class='h-16' alt='MedTech Signature' onerror='this.style.display=\"none\"'>
                        </div>
                    </div>";
                }
            } catch (\Exception $e) {
                \Log::error('Signature image error: ' . $e->getMessage());
            }
        }

        return "
        <div class='space-y-6'>
            <!-- Machine Information -->
            <div class='bg-gray-50 p-4 rounded-lg'>
                <h3 class='text-lg font-semibold text-gray-900 mb-3'>Machine Information</h3>
                <div class='grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div>
                        <p class='text-sm text-gray-600'>Client Location</p>
                        <p class='font-medium'>" . ($serviceRecord->machine->client_location ?? 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Machine Name</p>
                        <p class='font-medium'>" . ($serviceRecord->machine->name ?? 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Model</p>
                        <p class='font-medium'>" . ($serviceRecord->machine->model ?? 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Serial Number</p>
                        <p class='font-medium text-blue-600'>" . ($serviceRecord->machine->serial_number ?? 'N/A') . "</p>
                    </div>
                </div>
            </div>

            <!-- Service Information -->
            <div class='bg-blue-50 p-4 rounded-lg'>
                <h3 class='text-lg font-semibold text-gray-900 mb-3'>Service Information</h3>
                <div class='grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div>
                        <p class='text-sm text-gray-600'>Service Date</p>
                        <p class='font-medium'>" . ($serviceRecord->service_date ? $serviceRecord->service_date->format('F j, Y g:i A') : 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Service Type</p>
                        <p class='font-medium'>{$serviceTypes}</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Service Engineer</p>
                        <p class='font-medium'>" . ($serviceRecord->service_engineer ?? 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Equipment Status</p>
                        <span class='inline-flex px-2 py-1 text-xs font-semibold rounded-full " . 
                        (($serviceRecord->equipment_status == 'Operational') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') . "'>
                            " . ($serviceRecord->equipment_status ?? 'Unknown') . "
                        </span>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Approved By</p>
                        <p class='font-medium'>" . ($serviceRecord->approved_by ?: 'N/A') . "</p>
                    </div>
                    <div>
                        <p class='text-sm text-gray-600'>Report ID</p>
                        <p class='font-medium'>#" . str_pad($serviceRecord->id, 4, '0', STR_PAD_LEFT) . "</p>
                    </div>
                </div>
            </div>

            <!-- Service Details -->
            <div class='bg-white p-4 border rounded-lg'>
                <h3 class='text-lg font-semibold text-gray-900 mb-3'>Service Details</h3>
                <div class='space-y-4'>
                    <div>
                        <p class='text-sm font-semibold text-gray-700 mb-1'>Identification/Verification:</p>
                        <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(e($serviceRecord->identification_verification ?? 'N/A')) . "</p>
                    </div>
                    <div>
                        <p class='text-sm font-semibold text-gray-700 mb-1'>Root Cause/Findings:</p>
                        <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(e($serviceRecord->root_cause_findings ?? 'N/A')) . "</p>
                    </div>
                    <div>
                        <p class='text-sm font-semibold text-gray-700 mb-1'>Action Taken:</p>
                        <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(e($serviceRecord->action_taken ?? 'N/A')) . "</p>
                    </div>
                    " . ($serviceRecord->recommendations ? "
                    <div>
                        <p class='text-sm font-semibold text-gray-700 mb-1'>Recommendations:</p>
                        <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(e($serviceRecord->recommendations)) . "</p>
                    </div>
                    " : "") . "
                </div>
            </div>

            {$partsHtml}
            {$beforeImagesHtml}
            {$afterImagesHtml}
            {$serviceImagesHtml}
            {$calibrationImagesHtml}
            {$signatureHtml}
        </div>";
    }

    /**
     * Generate HTML for images section
     */
    private function generateImagesSectionHtml($images, $title)
    {
        if (empty($images) || !is_array($images)) {
            return '';
        }

        $imagesHtml = '';
        foreach ($images as $image) {
            try {
                if (Storage::disk('public')->exists($image)) {
                    $imageUrl = Storage::url($image);
                    $imagesHtml .= "
                    <div class='relative group'>
                        <img src='{$imageUrl}' 
                             class='w-32 h-32 object-cover rounded-lg border border-gray-300 shadow-sm cursor-pointer hover:opacity-90 transition-opacity'
                             alt='{$title}'
                             onclick='openImageModal(\"{$imageUrl}\")'>
                    </div>";
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        if (empty($imagesHtml)) {
            return '';
        }

        return "
        <div class='mt-4'>
            <h4 class='font-semibold text-gray-900 mb-2'>{$title}:</h4>
            <div class='flex flex-wrap gap-4'>
                {$imagesHtml}
            </div>
        </div>";
    }

    /**
     * Generate HTML for print view
     */
    private function generatePrintHtml($serviceRecord)
    {
        $serviceTypes = is_array($serviceRecord->service_type) 
            ? implode(', ', $serviceRecord->service_type)
            : $serviceRecord->service_type;

        $partsReplaced = '';
        if (!empty($serviceRecord->parts_replaced)) {
            foreach ($serviceRecord->parts_replaced as $part) {
                $partsReplaced .= "
                    <tr>
                        <td>" . ($part['qty'] ?? '') . "</td>
                        <td>" . ($part['particulars'] ?? '') . "</td>
                        <td>" . ($part['si_dr_no'] ?? '') . "</td>
                    </tr>
                ";
            }
        }

        // Generate image sections
        $beforeImagesHtml = $this->generatePrintImagesSection($serviceRecord->before_images, 'BEFORE SERVICE');
        $afterImagesHtml = $this->generatePrintImagesSection($serviceRecord->after_images, 'AFTER SERVICE');
        $serviceImagesHtml = $this->generatePrintImagesSection($serviceRecord->service_images, 'SERVICE PROCESS');
        $calibrationImagesHtml = $this->generatePrintImagesSection($serviceRecord->calibration_images, 'CALIBRATION');

        $recommendations = $serviceRecord->recommendations ? nl2br(e($serviceRecord->recommendations)) : 'N/A';

        // Generate signature HTML
        // Generate signature HTML from file path
            $signatureHtml = "
                <div class='signature-area'>
                    <div class='signature-box'>
                        <div class='signature-label'>APPROVED BY (MEDTECH)</div>";

            // Medtech signature
            if ($serviceRecord->medtech_signature && Storage::disk('public')->exists($serviceRecord->medtech_signature)) {
                $signatureUrl = Storage::url($serviceRecord->medtech_signature);
                $signatureHtml .= "
                        <div class='signature-image'>
                            <img src='{$signatureUrl}' alt='MedTech Signature'>
                        </div>";
            } else {
                $signatureHtml .= "
                        <div class='signature-image'>&nbsp;</div>";
            }

            $signatureHtml .= "
                        <div class='signature-line'></div>
                        <div class='signature-name'>" . ($serviceRecord->approved_by ?? 'N/A') . "</div>
                        <div class='signature-title'>Medical Technologist</div>
                    </div>

                    <div class='signature-box'>
                        <div class='signature-label'>SERVICE ENGINEER</div>";

            // Service engineer signature — lookup from users table
            $engineerName = trim($serviceRecord->service_engineer ?? '');
            $engineerUser = null;
            if (!empty($engineerName)) {
                $engineerUser = \App\Models\User::whereRaw("CONCAT(first_name, ' ', last_name) = ?", [$engineerName])->first();
                if (!$engineerUser) {
                    $nameParts = explode(' ', $engineerName);
                    $engineerUser = \App\Models\User::where('first_name', $nameParts[0])
                        ->orWhere('last_name', end($nameParts))
                        ->first();
                }
            }

            if ($engineerUser && !empty($engineerUser->signature) && Storage::disk('public')->exists($engineerUser->signature)) {
                $engineerSignatureUrl = Storage::url($engineerUser->signature);
                $signatureHtml .= "
                        <div class='signature-image'>
                            <img src='{$engineerSignatureUrl}' alt='Service Engineer Signature'>
                        </div>";
            } else {
                $signatureHtml .= "
                        <div class='signature-image'>&nbsp;</div>";
            }

            $signatureHtml .= "
                        <div class='signature-line'></div>
                        <div class='signature-name'>" . ($serviceRecord->service_engineer ?? 'N/A') . "</div>
                        <div class='signature-title'>" . ($serviceRecord->service_engineer_department ?? 'Engineering') . "</div>
                    </div>
                </div>";

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Service Report #{$serviceRecord->id}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; }
                @page { size: A4; margin: 0.5in; }
                
                .print-container {
                    max-width: 8.5in;
                    margin: 20px auto;
                    background: white;
                    padding: 0.75in;
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                }

                .header {
                    display: flex;
                    align-items: center;
                    border-bottom: 3px solid #1a73e8;
                    padding-bottom: 15px;
                    margin-bottom: 20px;
                }

                .logo-section { flex-shrink: 0; margin-right: 20px; }
                .logo-section img { width: 90px; height: auto; }
                
                .report-title { flex-grow: 1; text-align: center; }
                .report-title h1 { font-size: 24px; color: #1a73e8; margin-bottom: 5px; }
                .report-title p { font-size: 11px; color: #666; }

                .section { margin-bottom: 20px; page-break-inside: avoid; }
                .section-title {
                    background: #1a73e8;
                    color: white;
                    padding: 8px 12px;
                    font-weight: 600;
                    font-size: 13px;
                    margin-bottom: 10px;
                    border-radius: 3px;
                }

                .two-column { display: flex; gap: 20px; }
                .col { flex: 1; }

                .field-group { margin-bottom: 10px; }
                .field-label { font-weight: 600; color: #1a73e8; font-size: 11px; margin-bottom: 2px; }
                .field-value { padding: 6px 8px; background: #f9f9f9; border-left: 3px solid #1a73e8; font-size: 12px; }

                .text-area-content {
                    padding: 10px;
                    background: #f9f9f9;
                    border-left: 3px solid #1a73e8;
                    font-size: 12px;
                    line-height: 1.5;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 10px;
                }
                table th {
                    background: #e8f0fe;
                    padding: 8px;
                    text-align: left;
                    font-size: 11px;
                    color: #1a73e8;
                }
                table td {
                    padding: 8px;
                    border-bottom: 1px solid #e0e0e0;
                    font-size: 11px;
                }

                .images-section { margin: 20px 0; }
                .images-container {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                    gap: 15px;
                }
                .image-wrapper img {
                    width: 100%;
                    height: 150px;
                    object-fit: cover;
                    border: 2px solid #1a73e8;
                    border-radius: 4px;
                }
                .image-caption { font-size: 10px; text-align: center; margin-top: 5px; }

                .signature-area {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 50px;
                }
                .signature-box {
                    flex: 1;
                    text-align: center;
                    padding: 0 20px;
                }
                .signature-label {
                    font-size: 10px;
                    font-weight: 600;
                    color: #1a73e8;
                    margin-bottom: 15px;
                }
                .signature-image { min-height: 50px; margin-bottom: 10px; }
                .signature-image img { max-height: 50px; max-width: 100%; }
                .signature-line { border-top: 2px solid #000; width: 100%; margin: 0 auto 5px; }
                .signature-name { font-weight: 600; font-size: 11px; }
                .signature-title { font-size: 10px; color: #666; }

                .status-badge {
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 3px;
                    font-size: 11px;
                    font-weight: 600;
                }
                .status-operational { background: #d4edda; color: #155724; }
                .status-not-operational { background: #f8d7da; color: #721c24; }

                @media print {
                    body { background: white; }
                    .print-container { box-shadow: none; margin: 0; padding: 0.5in; }
                    .no-print { display: none !important; }
                }

                @media screen {
                    .no-print {
                        text-align: center;
                        margin-bottom: 20px;
                        padding: 15px;
                        background: #f0f0f0;
                    }
                    .btn-print, .btn-close {
                        padding: 10px 20px;
                        margin: 0 5px;
                        border: none;
                        border-radius: 4px;
                        cursor: pointer;
                        font-size: 14px;
                        font-weight: 600;
                    }
                    .btn-print { background: #1a73e8; color: white; }
                    .btn-close { background: #6c757d; color: white; }
                }
            </style>
        </head>
        <body>
            <div class='no-print'>
                <button class='btn-print' onclick='window.print()'>Print Report</button>
                <button class='btn-close' onclick='window.close()'>Close</button>
            </div>

            <div class='print-container'>
                <div class='header'>
                    <div class='logo-section'>
                        <img src='" . asset('images/logo.png') . "' alt='Logo'>
                    </div>
                    <div class='report-title'>
                        <h1>SERVICE REPORT</h1>
                        <p>Report ID: #{$serviceRecord->id} | Date: " . $serviceRecord->service_date->format('F j, Y g:i A') . "</p>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>Machine Details</div>
                    <div class='two-column'>
                        <div class='col'>
                            <div class='field-group'>
                                <div class='field-label'>Client Location</div>
                                <div class='field-value'>" . ($serviceRecord->machine->client_location ?? 'N/A') . "</div>
                            </div>
                            <div class='field-group'>
                                <div class='field-label'>Machine Name</div>
                                <div class='field-value'>" . ($serviceRecord->machine->name ?? 'N/A') . "</div>
                            </div>
                        </div>
                        <div class='col'>
                            <div class='field-group'>
                                <div class='field-label'>Model</div>
                                <div class='field-value'>" . ($serviceRecord->machine->model ?? 'N/A') . "</div>
                            </div>
                            <div class='field-group'>
                                <div class='field-label'>Serial Number</div>
                                <div class='field-value'>" . ($serviceRecord->machine->serial_number ?? 'N/A') . "</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>Service Information</div>
                    <div class='two-column'>
                        <div class='col'>
                            <div class='field-group'>
                                <div class='field-label'>Service Type</div>
                                <div class='field-value'>{$serviceTypes}</div>
                            </div>
                            <div class='field-group'>
                                <div class='field-label'>Service Engineer</div>
                                <div class='field-value'>" . ($serviceRecord->service_engineer ?? 'N/A') . "</div>
                            </div>
                        </div>
                        <div class='col'>
                            <div class='field-group'>
                                <div class='field-label'>Equipment Status</div>
                                <div class='field-value'>
                                    <span class='status-badge " . ($serviceRecord->equipment_status == 'Operational' ? 'status-operational' : 'status-not-operational') . "'>
                                        " . ($serviceRecord->equipment_status ?? 'N/A') . "
                                    </span>
                                </div>
                            </div>
                            <div class='field-group'>
                                <div class='field-label'>Approved By</div>
                                <div class='field-value'>" . ($serviceRecord->approved_by ?? 'N/A') . "</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>Service Details</div>
                    <div class='field-group'>
                        <div class='field-label'>Identification / Verification</div>
                        <div class='text-area-content'>" . nl2br(e($serviceRecord->identification_verification ?? 'N/A')) . "</div>
                    </div>
                    <div class='field-group'>
                        <div class='field-label'>Root Cause / Findings</div>
                        <div class='text-area-content'>" . nl2br(e($serviceRecord->root_cause_findings ?? 'N/A')) . "</div>
                    </div>
                    <div class='field-group'>
                        <div class='field-label'>Action Taken</div>
                        <div class='text-area-content'>" . nl2br(e($serviceRecord->action_taken ?? 'N/A')) . "</div>
                    </div>
                    <div class='field-group'>
                        <div class='field-label'>Recommendations</div>
                        <div class='text-area-content'>{$recommendations}</div>
                    </div>
                </div>

                " . (!empty($partsReplaced) ? "
                <div class='section'>
                    <div class='section-title'>Parts Replaced</div>
                    <table>
                        <thead>
                            <tr><th>Qty</th><th>Particulars</th><th>SI/DR No.</th></tr>
                        </thead>
                        <tbody>{$partsReplaced}</tbody>
                    </table>
                </div>" : "") . "

                {$beforeImagesHtml}
                {$afterImagesHtml}
                {$serviceImagesHtml}
                {$calibrationImagesHtml}

                {$signatureHtml}
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Generate print images section
     */
    private function generatePrintImagesSection($images, $title)
    {
        if (empty($images) || !is_array($images)) {
            return '';
        }

        $validImages = [];
        foreach ($images as $image) {
            if (Storage::disk('public')->exists($image)) {
                $validImages[] = Storage::url($image);
            }
        }

        if (empty($validImages)) {
            return '';
        }

        $imagesHtml = '';
        foreach ($validImages as $index => $imageUrl) {
            $imagesHtml .= "
                <div class='image-wrapper'>
                    <img src='{$imageUrl}' alt='{$title}'>
                    <div class='image-caption'>Image " . ($index + 1) . "</div>
                </div>";
        }

        return "
        <div class='section'>
            <div class='section-title'>{$title}</div>
            <div class='images-container'>
                {$imagesHtml}
            </div>
        </div>";
    }

    /**
     * Generate HTML for multiple reports printing
     */
    private function generateMultipleReportsHtml($serviceRecords)
    {
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <title>Service Reports</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .report { page-break-after: always; margin-bottom: 30px; padding: 20px; }
                .header {
                    display: flex;
                    align-items: center;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                    margin-bottom: 20px;
                }
                .logo { width: 80px; margin-right: 20px; }
                .report-title { flex-grow: 1; text-align: center; }
                .section { margin-bottom: 15px; }
                .section-title { background: #f0f0f0; padding: 5px; font-weight: bold; }
                .row { display: flex; margin-bottom: 5px; }
                .col { flex: 1; }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class='no-print' style='text-align: center; margin-bottom: 20px;'>
                <button onclick='window.print()' style='padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer;'>Print All Reports</button>
                <button onclick='window.close()' style='padding: 10px 20px; background: #6c757d; color: white; border: none; cursor: pointer;'>Close</button>
            </div>
        ";

        foreach ($serviceRecords as $record) {
            $serviceTypes = is_array($record->service_type) 
                ? implode(', ', $record->service_type)
                : $record->service_type;

            $html .= "
            <div class='report'>
                <div class='header'>
                    <div class='logo'>
                        <img src='" . asset('images/logo.png') . "' alt='Logo' style='width:100%;'>
                    </div>
                    <div class='report-title'>
                        <h2>SERVICE REPORT</h2>
                        <p>ID: #{$record->id} | Date: " . $record->service_date->format('M j, Y') . "</p>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>MACHINE DETAILS</div>
                    <div class='row'>
                        <div class='col'><strong>Client:</strong> {$record->machine->client_location}</div>
                        <div class='col'><strong>Machine:</strong> {$record->machine->name}</div>
                    </div>
                    <div class='row'>
                        <div class='col'><strong>Model:</strong> {$record->machine->model}</div>
                        <div class='col'><strong>Serial:</strong> {$record->machine->serial_number}</div>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>SERVICE INFORMATION</div>
                    <div class='row'>
                        <div class='col'><strong>Type:</strong> {$serviceTypes}</div>
                        <div class='col'><strong>Engineer:</strong> {$record->service_engineer}</div>
                    </div>
                    <div class='row'>
                        <div class='col'><strong>Status:</strong> {$record->equipment_status}</div>
                        <div class='col'><strong>Approved:</strong> {$record->approved_by}</div>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>SERVICE DETAILS</div>
                    <p><strong>Findings:</strong> " . Str::limit($record->root_cause_findings, 150) . "</p>
                    <p><strong>Action:</strong> " . Str::limit($record->action_taken, 150) . "</p>
                </div>
            </div>
            ";
        }

        $html .= "
        </body>
        </html>
        ";

        return $html;
    }
}