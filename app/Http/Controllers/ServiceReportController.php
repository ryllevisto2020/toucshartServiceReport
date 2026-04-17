<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\ServiceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Classes\SimplePdf;


class ServiceReportController extends Controller
{
         public function service(Request $request)
{
    $query = Machine::query();
    
    // Apply filters
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }
    if ($request->filled('location')) {
        $query->where('client_location', $request->location);
    }
    if ($request->filled('service_status')) {
        switch ($request->service_status) {
            case 'overdue':
                $query->where('next_service_date', '<', now());
                break;
            case 'due_soon':
                $query->whereBetween('next_service_date', [now(), now()->addDays(7)]);
                break;
            case 'upcoming':
                $query->whereBetween('next_service_date', [now()->addDays(8), now()->addDays(30)]);
                break;
            case 'current':
                $query->where('next_service_date', '>', now()->addDays(30));
                break;
        }
    }
     if ($request->filled('serial_search')) {
        $query->where('serial_number', 'like', '%' . $request->serial_search . '%');
    }
    
    
    // Get machines with pagination
    $machines = $query->orderBy('next_service_date', 'asc')->paginate(20);
    
    // Get unique locations - TRIMMED, CLEANED, AND SORTED
    $locations = Machine::distinct()
        ->pluck('client_location')
        ->map(function($location) {
            return trim($location); // Remove leading/trailing spaces
        })
        ->filter(function($location) {
            return !empty($location); // Remove empty values
        })
        ->sort() // Sort alphabetically (case-insensitive by default in Laravel)
        ->values(); // Reset array keys
    
    return view('engineer.service', compact('machines', 'locations'));
}

public function completeService(Request $request, Machine $machine) {
    set_time_limit(300);
    
    \Log::info('Service completion started', [
        'machine_id' => $machine->id,
        'has_image_urls' => $request->has('image_urls'),
        'request_size' => strlen(json_encode($request->except(['medtech_signature', 'image_urls'])))
    ]);

    try {
        DB::beginTransaction();

        // Validate required fields
        $validated = $request->validate([
            'medtech_signature' => 'required|string',
            'identification' => 'required|string',
            'root_cause' => 'required|string',
            'action_taken' => 'required|string',
            'equipment_status' => 'required|in:Operational,Not Operational',
            'approved_by' => 'required|string',
            'service_engineer' => 'required|string',
        ]);

        // Process signature
        $signaturePath = null;
        if ($request->filled('medtech_signature')) {
            $signaturePath = $this->processBase64Image(
                $request->input('medtech_signature'),
                'service-reports/signatures',
                'sig_' . $machine->id . '_' . time()
            );
            if (!$signaturePath) {
                throw new \Exception('Failed to save signature');
            }
        }

        // Initialize image paths array
        $imagePaths = [
            'before' => [],
            'after' => [],
            'service' => [],
            'calibration' => []
        ];

        // Get uploaded image paths from JSON (already uploaded separately)
        if ($request->filled('image_urls')) {
            try {
                $uploadedPaths = json_decode($request->input('image_urls'), true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    // Validate and filter paths
                    foreach ($imagePaths as $category => &$paths) {
                        if (isset($uploadedPaths[$category]) && is_array($uploadedPaths[$category])) {
                            $paths = array_filter(
                                $uploadedPaths[$category],
                                fn($path) => is_string($path) && !empty($path)
                            );
                        }
                    }
                    \Log::info('Image paths processed', ['count' => array_sum(array_map('count', $imagePaths))]);
                }
            } catch (\Exception $e) {
                \Log::error('Error parsing image URLs: ' . $e->getMessage());
                // Continue without images - they may have failed to upload
            }
        }

        // Process service types
        $serviceTypes = [];
        if ($request->filled('service_type')) {
            $inputTypes = $request->input('service_type');
            $serviceTypes = is_array($inputTypes) 
                ? array_filter($inputTypes) 
                : [$inputTypes];
        }

        // Process parts replaced
        $partsReplaced = [];
        if ($request->filled('qty')) {
            $qty = (array)$request->input('qty', []);
            $particulars = (array)$request->input('particulars', []);
            $si_dr_no = (array)$request->input('si_dr_no', []);

            foreach ($qty as $index => $qtyValue) {
                if ($qtyValue && isset($particulars[$index]) && !empty(trim($particulars[$index]))) {
                    $partsReplaced[] = [
                        'qty' => intval($qtyValue),
                        'particulars' => trim($particulars[$index]),
                        'si_dr_no' => isset($si_dr_no[$index]) ? trim($si_dr_no[$index]) : ''
                    ];
                }
            }
        }

        // Create service record
        $serviceRecord = ServiceRecord::create([
            'machine_id' => $machine->id,
            'service_type' => $serviceTypes,
            'identification_verification' => $validated['identification'],
            'root_cause_findings' => $validated['root_cause'],
            'action_taken' => $validated['action_taken'],
            'equipment_status' => $validated['equipment_status'],
            'recommendations' => $request->input('recommendations', ''),
            'parts_replaced' => $partsReplaced,
            'approved_by' => $validated['approved_by'],
            'medtech_signature' => $signaturePath,
            'service_engineer' => $validated['service_engineer'],
            'service_engineer_department' => $request->input('service_engineer_department', auth()->user()->department ?? 'Engineering'),
            'service_date' => now(),
            'before_images' => $imagePaths['before'],
            'after_images' => $imagePaths['after'],
            'service_images' => $imagePaths['service'],
            'calibration_images' => $imagePaths['calibration'],
            'completed_by_user_id' => auth()->id(),
        ]);

        // Update machine status
        $machine->update([
            'status' => $validated['equipment_status'],
            'last_service_date' => now(),
            'next_service_date' => now()->addDays($machine->service_interval_days ?? 30)
        ]);

        DB::commit();
        
        \Log::info('Service report completed successfully', [
            'record_id' => $serviceRecord->id,
            'machine_id' => $machine->id,
            'total_images' => array_sum(array_map('count', $imagePaths))
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service report submitted successfully!',
            'record_id' => $serviceRecord->id,
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Service report error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'machine_id' => $machine->id
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to submit service report: ' . $e->getMessage()
        ], 500);
    }
}
 public function uploadImage(Request $request)
{
    try {
        \Log::info('Image upload attempt', [
            'has_file' => $request->hasFile('image'),
            'category' => $request->input('category'),
            'machine_id' => $request->input('machine_id'),
            'file_size' => $request->file('image') ? $request->file('image')->getSize() : 0
        ]);

        $request->validate([
            'image' => 'required|file|image|max:5120', // 5MB per image
            'category' => 'required|in:before,after,service,calibration',
            'machine_id' => 'required|integer'
        ]);

        $file = $request->file('image');
        $category = $request->input('category');
        $machineId = $request->input('machine_id');

        $directory = "service-reports/{$category}";

        // Generate unique filename
        $filename = time() . '_' . $machineId . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $directory . '/' . $filename;

        // Create directory if it doesn't exist
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory, 0755, true);
        }

        // Store the file
        $file->storeAs($directory, $filename, 'public');

        \Log::info('Image uploaded successfully', [
            'path' => $path,
            'category' => $category,
            'size' => $file->getSize(),
            'full_path' => Storage::disk('public')->path($path)
        ]);

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => Storage::url($path),
            'message' => 'Image uploaded successfully'
        ]);

    } catch (\Exception $e) {
        \Log::error('Image upload error: ' . $e->getMessage());
        \Log::error('Stack trace: ' . $e->getTraceAsString());

        return response()->json([
            'success' => false,
            'message' => 'Failed to upload image: ' . $e->getMessage()
        ], 500);
    }
}
   private function processBase64Image($imageData, $directory, $filenamePrefix)
{
    if (empty($imageData)) return null;

    try {
        if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
            $imageData = substr($imageData, strpos($imageData, ',') + 1);
            $extension = strtolower($type[1]);
        } else {
            $extension = 'png';
        }

        $decodedData = base64_decode($imageData, true);

        if ($decodedData === false || strlen($decodedData) < 50) {
            throw new \Exception('Invalid image data');
        }

        $filename = $filenamePrefix . '_' . time() . '.' . $extension;
        
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory, 0755, true);
        }

        $path = $directory . '/' . $filename;
        
        // For signatures, ensure they're saved as PNG with white background
        if (strpos($directory, 'signatures') !== false) {
            // You could use GD or Imagick here to ensure white background
            // For now, just save as is
            Storage::disk('public')->put($path, $decodedData);
            
            \Log::info('Signature saved', [
                'path' => $path,
                'size' => strlen($decodedData),
                'type' => $extension
            ]);
        } else {
            Storage::disk('public')->put($path, $decodedData);
        }

        return $path;

    } catch (\Exception $e) {
        \Log::error('Image processing error: ' . $e->getMessage());
        return null;
    }
}
    
    private function processParts($qty, $particulars, $si_dr_no)
    {
        $parts = [];

        if (!is_array($qty) || empty($qty)) {
            return $parts;
        }

        foreach ($qty as $index => $qtyValue) {
            if (!$qtyValue || empty($particulars[$index] ?? null)) {
                continue;
            }

            $parts[] = [
                'qty' => $qtyValue,
                'particulars' => $particulars[$index],
                'si_dr_no' => $si_dr_no[$index] ?? ''
            ];
        }

        return $parts;
    }

    public function getLastServiceRecord(Machine $machine)
    {
        $lastRecord = $machine->serviceRecords()
            ->latest('service_date')
            ->first();

        return response()->json([
            'success' => true,
            'record' => $lastRecord
        ]);
    }

     public function deleteImage(Request $request)
    {
        try {
            $path = $request->input('path');

            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            return response()->json([
                'success' => true,
                'message' => 'Image deleted'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete image'
            ], 500);
        }
    }

    /**
     * Display paginated service reports with filtering
     */
    public function pms(Request $request)
    {
        // Build the query with joins for better performance
        $query = ServiceRecord::with(['machine'])
            ->join('machines', 'service_records.machine_id', '=', 'machines.id')
            ->select('service_records.*');

        // Apply filters
        if ($request->filled('client_name')) {
            $query->where('machines.client_location', 'like', '%' . $request->client_name . '%');
        }

        if ($request->filled('serial_number')) {
            $query->where('machines.serial_number', 'like', '%' . $request->serial_number . '%');
        }

        if ($request->filled('client_location')) {
            $query->where('machines.client_location', $request->client_location);
        }

        if ($request->filled('service_type')) {
            $query->whereJsonContains('service_records.service_type', $request->service_type);
        }

        if ($request->filled('date_from')) {
            $query->where('service_records.service_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('service_records.service_date', '<=', $request->date_to);
        }

        if ($request->filled('service_engineer')) {
            $query->where('service_records.service_engineer', $request->service_engineer);
        }

        if ($request->filled('equipment_status')) {
            $query->where('service_records.equipment_status', $request->equipment_status);
        }
        if ($request->filled('problem')) {
            $query->where(function ($q) use ($request) {
                $q->where('service_records.identification_verification', 'like', '%' . $request->problem . '%')
                ->orWhere('service_records.root_cause_findings', 'like', '%' . $request->problem . '%')
                ->orWhere('service_records.action_taken', 'like', '%' . $request->problem . '%')
                ->orWhere('service_records.recommendations', 'like', '%' . $request->problem . '%');
            });
        }

        // Order by latest service date
        $serviceRecords = $query->orderBy('service_records.service_date', 'desc')->paginate(15);

        // Get filter options
        $clients = Machine::distinct()
            ->whereNotNull('client_location')
            ->pluck('client_location')
            ->sort()
            ->values();

        $locations = Machine::distinct()
            ->whereNotNull('client_location')
            ->pluck('client_location')
            ->sort()
            ->values();

        $engineers = ServiceRecord::distinct()
            ->whereNotNull('service_engineer')
            ->pluck('service_engineer')
            ->sort()
            ->values();

        // Get statistics
        $totalServices = ServiceRecord::count();
        $monthlyServices = ServiceRecord::whereMonth('service_date', now()->month)
            ->whereYear('service_date', now()->year)
            ->count();
        $activeEngineers = ServiceRecord::distinct('service_engineer')->count('service_engineer');

        return view('engineer.pms', compact(
            'serviceRecords',
            'clients',
            'locations',
            'engineers',
            'totalServices',
            'monthlyServices',
            'activeEngineers'
        ));
    }

    /**
     * Show specific service record details (for modal view)
     * FIXED: Added proper error handling and model loading
     */
  public function details($id)
{
    try {
        \Log::info('Service details requested for ID: ' . $id);
        
        $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
        
        \Log::info('Service record found: ' . $serviceRecord->id);
        
        // Generate the HTML content for the modal
        $html = $this->generateServiceDetailsHtml($serviceRecord);
        
        return response()->json([
            'success' => true,
            'html' => $html,
            'record' => $serviceRecord
        ]);
    } catch (\Exception $e) {
        \Log::error('Service details error: ' . $e->getMessage());
        \Log::error('Stack trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'success' => false,
            'message' => 'Service record not found: ' . $e->getMessage()
        ], 500);
    }
}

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

    // Generate image sections with proper URLs
    $beforeImagesHtml = $this->generateImagesSectionHtml($serviceRecord->before_images, 'Before Images');
    $afterImagesHtml = $this->generateImagesSectionHtml($serviceRecord->after_images, 'After Images');
    $serviceImagesHtml = $this->generateImagesSectionHtml($serviceRecord->service_images, 'Service Images');
    $calibrationImagesHtml = $this->generateImagesSectionHtml($serviceRecord->calibration_images, 'Calibration Images');

    // MedTech signature section
    $medtechSignatureHtml = '';
    if ($serviceRecord->medtech_signature) {
        try {
            if (Storage::disk('public')->exists($serviceRecord->medtech_signature)) {
                $signatureUrl = Storage::url($serviceRecord->medtech_signature);
                $medtechSignatureHtml = "
                <div class='mt-4'>
                    <h4 class='font-semibold text-gray-900 mb-2'>MedTech Signature:</h4>
                    <div class='border border-gray-300 rounded p-2 bg-white inline-block'>
                        <img src='{$signatureUrl}' class='h-16' alt='MedTech Signature' onerror='this.style.display=\"none\"'>
                    </div>
                </div>";
            }
        } catch (\Exception $e) {
            \Log::error('MedTech signature image error: ' . $e->getMessage());
        }
    }

    // FETCH ENGINEER SIGNATURE FROM USER MODEL
    $engineerSignatureHtml = '';
    if ($serviceRecord->service_engineer) {
        try {
                $engineer = \App\Models\User::where(function($q) use ($serviceRecord) {
                    $q->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $serviceRecord->service_engineer . '%']);
                })->first();            if ($engineer && $engineer->signature) {
                if (Storage::disk('public')->exists($engineer->signature)) {
                    $signatureUrl = Storage::url($engineer->signature);
                    $engineerSignatureHtml = "
                    <div class='mt-4'>
                        <h4 class='font-semibold text-gray-900 mb-2'>Engineer Signature:</h4>
                        <div class='border border-gray-300 rounded p-2 bg-white inline-block'>
                            <img src='{$signatureUrl}' class='h-16' alt='Engineer Signature' onerror='this.style.display=\"none\"'>
                        </div>
                    </div>";
                    
                    \Log::info('Engineer signature loaded for details', [
                        'engineer' => $serviceRecord->service_engineer,
                        'path' => $engineer->signature
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Engineer signature image error: ' . $e->getMessage());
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
                    <p class='font-medium'>" . ($serviceRecord->service_date ? $serviceRecord->service_date->format('F j, Y') : 'N/A') . "</p>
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
                    <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(htmlspecialchars($serviceRecord->identification_verification ?? 'N/A')) . "</p>
                </div>
                <div>
                    <p class='text-sm font-semibold text-gray-700 mb-1'>Root Cause/Findings:</p>
                    <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(htmlspecialchars($serviceRecord->root_cause_findings ?? 'N/A')) . "</p>
                </div>
                <div>
                    <p class='text-sm font-semibold text-gray-700 mb-1'>Action Taken:</p>
                    <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(htmlspecialchars($serviceRecord->action_taken ?? 'N/A')) . "</p>
                </div>
                " . ($serviceRecord->recommendations ? "
                <div>
                    <p class='text-sm font-semibold text-gray-700 mb-1'>Recommendations:</p>
                    <p class='text-gray-900 bg-gray-50 p-3 rounded'>" . nl2br(htmlspecialchars($serviceRecord->recommendations)) . "</p>
                </div>
                " : "") . "
            </div>
        </div>

        {$partsHtml}
        {$beforeImagesHtml}
        {$afterImagesHtml}
        {$serviceImagesHtml}
        {$calibrationImagesHtml}
        {$medtechSignatureHtml}
        {$engineerSignatureHtml}

        <!-- Action Buttons -->
        <div class='flex justify-end space-x-3 pt-4 border-t'>
            <button onclick='editServiceReport({$serviceRecord->id})' class='px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition-colors'>
                <i class='fas fa-edit mr-2'></i>Edit
            </button>
            <button onclick='printServiceReport({$serviceRecord->id})' class='px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors'>
                <i class='fas fa-print mr-2'></i>Print
            </button>
            <button onclick='deleteServiceReport({$serviceRecord->id})' class='px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors'>
                <i class='fas fa-trash mr-2'></i>Delete
            </button>
        </div>
    </div>";
}
    /**
     * Generate HTML for service details modal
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
                             class='w-32 h-32 object-cover rounded-lg border border-gray-300 shadow-sm'
                             alt='{$title}'
                             onerror='this.style.display=\"none\"'
                             onclick='openImageModal(\"{$imageUrl}\")'>
                        <div class='absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all rounded-lg cursor-pointer'></div>
                    </div>";
                }
            } catch (\Exception $e) {
                \Log::error("Image loading error for {$title}: " . $e->getMessage());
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
     * Show service record for viewing
     */
    public function show($id)
    {
        try {
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            return response()->json([
                'success' => true,
                'record' => $serviceRecord
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found'
            ], 404);
        }
    }

    /**
     * Get service record data for editing
     * FIXED: Added proper error handling
     */
    public function edit($id)
    {
        try {
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            
            // Generate edit form HTML
            $editHtml = $this->generateEditFormHtml($serviceRecord);
            
            return response()->json([
                'success' => true,
                'record' => $serviceRecord,
                'edit_html' => $editHtml
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Generate HTML for edit form modal
     */
    private function generateEditFormHtml($serviceRecord)
    {
        $serviceTypes = is_array($serviceRecord->service_type) 
            ? $serviceRecord->service_type[0] 
            : $serviceRecord->service_type;

        $partsHtml = '';
        if (!empty($serviceRecord->parts_replaced)) {
            foreach ($serviceRecord->parts_replaced as $part) {
                $partsHtml .= "
                <div class='flex gap-2 items-center mb-2'>
                    <input name='qty[]' type='number' min='1' value='{$part['qty']}' class='w-20 rounded border px-2 py-1'>
                    <input name='particulars[]' type='text' value='{$part['particulars']}' class='flex-1 rounded border px-2 py-1'>
                    <input name='si_dr_no[]' type='text' value='{$part['si_dr_no']}' class='w-32 rounded border px-2 py-1'>
                    <button type='button' class='text-red-500 remove-part'>&times;</button>
                </div>";
            }
        }

        return "
        <form id='edit-service-form' data-record-id='{$serviceRecord->id}'>
            <div class='space-y-4'>
                <div class='grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div>
                        <label class='block text-sm font-medium text-gray-700 mb-1'>Service Engineer</label>
                        <input type='text' name='service_engineer' value='{$serviceRecord->service_engineer}' 
                               class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500' required>
                    </div>
                    <div>
                        <label class='block text-sm font-medium text-gray-700 mb-1'>Service Type</label>
                        <select name='service_type' class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500' required>
                            <option value='PMS' " . ($serviceTypes == 'PMS' ? 'selected' : '') . ">PMS</option>
                            <option value='Troubleshooting' " . ($serviceTypes == 'Troubleshooting' ? 'selected' : '') . ">Troubleshooting</option>
                            <option value='Installation' " . ($serviceTypes == 'Installation' ? 'selected' : '') . ">Installation</option>
                            <option value='Warranty' " . ($serviceTypes == 'Warranty' ? 'selected' : '') . ">Warranty</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>Root Cause/Findings</label>
                    <textarea name='root_cause_findings' rows='3' 
                              class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500' 
                              required>{$serviceRecord->root_cause_findings}</textarea>
                </div>

                <div>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>Action Taken</label>
                    <textarea name='action_taken' rows='3' 
                              class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500' 
                              required>{$serviceRecord->action_taken}</textarea>
                </div>

                <div class='grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div>
                        <label class='block text-sm font-medium text-gray-700 mb-1'>Equipment Status</label>
                        <select name='equipment_status' class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500' required>
                            <option value='Operational' " . ($serviceRecord->equipment_status == 'Operational' ? 'selected' : '') . ">Operational</option>
                            <option value='Not Operational' " . ($serviceRecord->equipment_status == 'Not Operational' ? 'selected' : '') . ">Not Operational</option>
                        </select>
                    </div>
                    <div>
                        <label class='block text-sm font-medium text-gray-700 mb-1'>Approved By</label>
                        <input type='text' name='approved_by' value='" . ($serviceRecord->approved_by ?: '') . "' 
                               class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500'>
                    </div>
                </div>

                <div>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>Recommendations</label>
                    <textarea name='recommendations' rows='2' 
                              class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500'>" . 
                              ($serviceRecord->recommendations ?: '') . "</textarea>
                </div>

                <!-- Parts Replaced Section -->
                <div>
                    <div class='flex justify-between items-center mb-2'>
                        <label class='block text-sm font-medium text-gray-700'>Parts Replaced</label>
                        <button type='button' onclick='addPartRowToEdit()' class='text-blue-600 hover:text-blue-800 text-sm'>
                            <i class='fas fa-plus mr-1'></i>Add Part
                        </button>
                    </div>
                    <div id='edit-parts-container'>
                        {$partsHtml}
                    </div>
                </div>

                <!-- Images Section -->
                <div>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>Add New Images</label>
                    <input type='file' name='images[]' multiple accept='image/*' 
                           class='w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500'>
                </div>
            </div>

            <div class='flex justify-end space-x-3 mt-6 pt-4 border-t'>
                <button type='button' onclick='closeEditModal()' class='px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 rounded-lg'>
                    Cancel
                </button>
                <button type='submit' class='px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg'>
                    <i class='fas fa-save mr-2'></i>Update Service Report
                </button>
            </div>
        </form>";
    }

    /**
     * Update service record
     * FIXED: Added proper error handling and parameter binding
     */
      public function update(Request $request, $id)
    {
        try {
            $serviceRecord = ServiceRecord::findOrFail($id);
            
            DB::beginTransaction();

           $validated = $request->validate([
            'service_engineer' => 'required|string|max:255',
            'service_type' => 'required|string|max:255',
            'root_cause_findings' => 'required|string',
            'action_taken' => 'required|string',
            'equipment_status' => 'required|in:Operational,Not Operational',
            'approved_by' => 'nullable|string|max:255',
            'recommendations' => 'nullable|string',
            
            // SIMPLIFIED - Accept any file up to 50MB
            'before_images.*' => 'nullable|file|max:51200',
            'after_images.*' => 'nullable|file|max:51200',
            'images.*' => 'nullable|file|max:51200',
            'calibration_images.*' => 'nullable|file|max:51200',
            
            'qty.*' => 'nullable|integer|min:1',
            'particulars.*' => 'required_with:qty.*|string',
            'si_dr_no.*' => 'required_with:qty.*|string',
        ]);

            // Process new before images if uploaded
            $beforeImagePaths = $serviceRecord->before_images ? $serviceRecord->before_images : [];
            if ($request->hasFile('before_images')) {
                foreach ($request->file('before_images') as $image) {
                    $path = $image->store('service-reports/before', 'public');
                    $beforeImagePaths[] = $path;
                }
            }

            // Process new after images if uploaded
            $afterImagePaths = $serviceRecord->after_images ? $serviceRecord->after_images : [];
            if ($request->hasFile('after_images')) {
                foreach ($request->file('after_images') as $image) {
                    $path = $image->store('service-reports/after', 'public');
                    $afterImagePaths[] = $path;
                }
            }

            // Process new service images if uploaded
            $serviceImagePaths = $serviceRecord->service_images ? $serviceRecord->service_images : [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $path = $image->store('service-reports/service', 'public');
                    $serviceImagePaths[] = $path;
                }
            }

            // Process new calibration images if uploaded
            $calibrationImagePaths = $serviceRecord->calibration_images ? $serviceRecord->calibration_images : [];
            if ($request->hasFile('calibration_images')) {
                foreach ($request->file('calibration_images') as $image) {
                    $path = $image->store('service-reports/calibration', 'public');
                    $calibrationImagePaths[] = $path;
                }
            }

            // Process parts replaced data
            $partsReplaced = [];
            if ($request->filled('qty')) {
                foreach ($request->qty as $index => $qty) {
                    if ($qty) {
                        $partsReplaced[] = [
                            'qty' => $qty,
                            'particulars' => $request->particulars[$index],
                            'si_dr_no' => $request->si_dr_no[$index]
                        ];
                    }
                }
            }

            $serviceRecord->update([
                'service_engineer' => $validated['service_engineer'],
                'service_type' => [$validated['service_type']],
                'root_cause_findings' => $validated['root_cause_findings'],
                'action_taken' => $validated['action_taken'],
                'equipment_status' => $validated['equipment_status'],
                'approved_by' => $validated['approved_by'],
                'recommendations' => $validated['recommendations'],
                'before_images' => $beforeImagePaths,
                'after_images' => $afterImagePaths,
                'service_images' => $serviceImagePaths,
                'calibration_images' => $calibrationImagePaths,
                'parts_replaced' => $partsReplaced,
            ]);

            $serviceRecord->machine->update([
                'status' => $validated['equipment_status']
            ]);

            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Service record updated successfully!',
                'record' => $serviceRecord->fresh()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update service record: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete service record
     * FIXED: Added proper parameter binding
     */
    public function destroy($id)
{
    try {
        $serviceRecord = ServiceRecord::findOrFail($id);
        
        DB::beginTransaction();

        // Delete all associated images including signature
        $allImages = array_merge(
            $serviceRecord->before_images ?? [],
            $serviceRecord->after_images ?? [],
            $serviceRecord->service_images ?? [],
            $serviceRecord->calibration_images ?? []
        );

        // Add signature to deletion list if exists
        if ($serviceRecord->medtech_signature) {
            $allImages[] = $serviceRecord->medtech_signature;
        }

        foreach ($allImages as $imagePath) {
            if (Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        $serviceRecord->delete();

        DB::commit();
        return response()->json([
            'success' => true,
            'message' => 'Service record deleted successfully!'
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Failed to delete service record: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Print single service report
     * FIXED: Added proper parameter binding
     */
    public function printServiceReport($id)
    {
        try {
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'record' => $serviceRecord,
                'print_html' => $this->generatePrintHtml($serviceRecord)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Print service reports with filters applied - Direct print version
     */
    public function printReports(Request $request)
    {
        $serviceRecords = $this->getFilteredServiceRecords($request)->get();
        
        return response()->json([
            'success' => true,
            'records' => $serviceRecords,
            'print_html' => $this->generateMultipleReportsHtml($serviceRecords)
        ]);
    }

    /**
     * Export service reports as CSV
     */
    public function exportReports(Request $request)
    {
        $serviceRecords = $this->getFilteredServiceRecords($request)->get();

        $headers = [
            'Service Date',
            'Client Location',
            'Machine Model',
            'Machine Name',
            'Serial Number',
            'Service Type',
            'Engineer',
            'Equipment Status',
            'Root Cause',
            'Action Taken',
            'Recommendations',
            'Before Images Count',
            'After Images Count',
            'Service Images Count',
            'Calibration Images Count'
        ];

        $csvContent = implode(',', $headers) . "\n";

        foreach ($serviceRecords as $record) {
            $serviceTypes = is_array($record->service_type) 
                ? implode(';', $record->service_type) 
                : $record->service_type;

            $row = [
                $record->service_date ? $record->service_date->format('Y-m-d') : '',
                $record->machine ? $record->machine->client_location : '',
                $record->machine ? $record->machine->model : '',
                $record->machine ? $record->machine->name : '',
                $record->machine ? $record->machine->serial_number : '',
                $serviceTypes,
                $record->service_engineer ? $record->service_engineer : '',
                $record->equipment_status ? $record->equipment_status : '',
                $record->root_cause_findings ? $record->root_cause_findings : '',
                $record->action_taken ? $record->action_taken : '',
                $record->recommendations ? $record->recommendations : '',
                count($record->before_images ?? []),
                count($record->after_images ?? []),
                count($record->service_images ?? []),
                count($record->calibration_images ?? [])
            ];
            
            $csvContent .= implode(',', array_map(function($field) {
                return '"' . str_replace('"', '""', $field) . '"';
            }, $row)) . "\n";
        }

        return response($csvContent)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="service-reports-' . now()->format('Y-m-d') . '.csv"');
    }

    /**
     * Download single service report
     */
    public function downloadServiceReport($id)
    {
        try {
            $serviceRecord = ServiceRecord::with(['machine'])->findOrFail($id);
            
            $filename = 'service-report-' . $serviceRecord->machine->serial_number . '-' . 
                       $serviceRecord->service_date->format('Y-m-d') . '.pdf';
            
            // You can implement PDF generation here using libraries like DomPDF or Snappy
            // For now, returning JSON with download URL
            return response()->json([
                'success' => true,
                'download_url' => route('service.print.single', $serviceRecord),
                'message' => 'Preparing download...'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service record not found: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Helper method to get filtered service records query
     */
    private function getFilteredServiceRecords(Request $request)
    {
        return ServiceRecord::with(['machine'])
            ->when($request->filled('client_name'), function($q) use ($request) {
                $q->whereHas('machine', function($query) use ($request) {
                    $query->where('client_location', 'like', '%' . $request->client_name . '%');
                });
            })
            ->when($request->filled('serial_number'), function($q) use ($request) {
                $q->whereHas('machine', function($query) use ($request) {
                    $query->where('serial_number', 'like', '%' . $request->serial_number . '%');
                });
            })
            ->when($request->filled('client_location'), function($q) use ($request) {
                $q->whereHas('machine', function($query) use ($request) {
                    $query->where('client_location', $request->client_location);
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
                $q->where('service_engineer', $request->service_engineer);
            })
            ->when($request->filled('equipment_status'), function($q) use ($request) {
                $q->where('equipment_status', $request->equipment_status);
            })
            ->orderBy('service_date', 'desc');
    }

    /**
     * Generate HTML for direct printing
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

    // Generate all image sections for printing
    $beforeImagesHtml = $this->generatePrintImagesSection($serviceRecord->before_images, 'BEFORE SERVICE');
    $afterImagesHtml = $this->generatePrintImagesSection($serviceRecord->after_images, 'AFTER SERVICE');
    $serviceImagesHtml = $this->generatePrintImagesSection($serviceRecord->service_images, 'SERVICE PROCESS');
    $calibrationImagesHtml = $this->generatePrintImagesSection($serviceRecord->calibration_images, 'CALIBRATION');

    $recommendations = $serviceRecord->recommendations ? nl2br(htmlspecialchars($serviceRecord->recommendations)) : 'N/A';

    // FETCH ENGINEER SIGNATURE FROM USER MODEL
    $engineerSignatureUrl = null;
    $engineerName = $serviceRecord->service_engineer ?? 'N/A';
    
    // Try to find the engineer by name
    if ($serviceRecord->service_engineer) {
        try {
                $engineer = \App\Models\User::where(function($q) use ($serviceRecord) {
                    $q->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $serviceRecord->service_engineer . '%']);
                })->first();            if ($engineer && $engineer->signature) {
               
                if (Storage::disk('public')->exists($engineer->signature)) {
                    $engineerSignatureUrl = Storage::url($engineer->signature);
                    \Log::info('Engineer signature found', [
                        'engineer' => $engineerName,
                        'path' => $engineer->signature,
                        'url' => $engineerSignatureUrl
                    ]);
                } else {
                    \Log::warning('Engineer signature file not found', [
                        'engineer' => $engineerName,
                        'path' => $engineer->signature
                    ]);
                }
            } else {
                \Log::info('No engineer signature found for: ' . $engineerName);
            }
        } catch (\Exception $e) {
            \Log::error('Error fetching engineer signature: ' . $e->getMessage());
        }
    }

    // Generate signature HTML
    $signatureHtml = "
    <div class='signature-area' style='display:flex; justify-content:space-between; margin-top:60px;'>
        
        <!-- MedTech Box -->
        <div class='signature-box' style='flex:1; text-align:center; padding:0 20px;'>
            <div class='signature-label'>APPROVED BY (MEDTECH)</div>
            <div style='min-height: 110px; display:flex; align-items:flex-end; justify-content:center; margin-bottom:8px;'>";

if ($serviceRecord->medtech_signature && Storage::disk('public')->exists($serviceRecord->medtech_signature)) {
    $signatureUrl = Storage::url($serviceRecord->medtech_signature);
    $signatureHtml .= "<img src='{$signatureUrl}' alt='MedTech Signature' style='max-height: 90px; max-width: 200px;'>";
} else {
    $signatureHtml .= "&nbsp;";
}

$signatureHtml .= "
            </div>
            <div style='border-top:2px solid #000; width:100%; margin-bottom:6px;'></div>
            <div style='font-weight:700; color:#333; font-size:13px; margin-bottom:2px;'>" . ($serviceRecord->approved_by ?? 'N/A') . "</div>
            <div style='font-size:11px; color:#666; font-style:italic;'>Medical Technologist</div>
        </div>

        <!-- Engineer Box -->
        <div class='signature-box' style='flex:1; text-align:center; padding:0 20px;'>
            <div class='signature-label'>SERVICE ENGINEER</div>
            <div style='min-height: 110px; display:flex; align-items:flex-end; justify-content:center; margin-bottom:8px;'>";

if ($engineerSignatureUrl) {
    $signatureHtml .= "<img src='{$engineerSignatureUrl}' alt='Engineer Signature' style='max-height: 110px; max-width: 200px;'>";
} else {
    $signatureHtml .= "&nbsp;";
}

$signatureHtml .= "
            </div>
            <div style='border-top:2px solid #000; width:100%; margin-bottom:6px;'></div>
            <div style='font-weight:700; color:#333; font-size:13px; margin-bottom:2px;'>{$engineerName}</div>
            <div style='font-size:11px; color:#666; font-style:italic;'>" . ($serviceRecord->service_engineer_department ?? 'Engineering') . "</div>
        </div>

    </div>";

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Service Report #{$serviceRecord->id}</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            html, body {
                width: 100%;
                height: 100%;
                background: #f5f5f5;
            }

            @page {
                size: A4;
                margin: 0.5in;
                @bottom-center {
                    content: counter(page) ' of ' counter(pages);
                    font-size: 10px;
                    color: #999;
                }
            }

            body {
                font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
                color: #333;
                line-height: 1.6;
                font-size: 13px;
            }

            .print-container {
                background: white;
                padding: 0.75in;
                margin: 0 auto;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }

            /* Header Styles */
            .header {
                display: flex;
                align-items: center;
                border-bottom: 3px solid #1a73e8;
                padding-bottom: 12px;
                margin-bottom: 20px;
                page-break-after: avoid;
            }

            .logo-section {
                flex-shrink: 0;
                margin-right: 20px;
            }

            .logo-section img {
                width: 90px;
                height: auto;
                display: block;
            }

            .report-title {
                flex-grow: 1;
                text-align: center;
            }

            .report-title h1 {
                font-size: 24px;
                font-weight: 700;
                color: #1a73e8;
                margin-bottom: 3px;
                letter-spacing: 0.5px;
            }

            .report-title p {
                font-size: 11px;
                color: #666;
                margin: 2px 0;
            }

            .report-id {
                font-weight: 600;
                color: #1a73e8;
            }

            /* Section Styles */
            .section {
                margin-bottom: 18px;
                page-break-inside: avoid;
            }

            .section-title {
                background: linear-gradient(135deg, #1a73e8 0%, #1765cc 100%);
                color: white;
                padding: 8px 12px;
                font-weight: 700;
                font-size: 12px;
                margin-bottom: 10px;
                letter-spacing: 0.5px;
                border-radius: 3px;
            }

            .section-content {
                padding: 0 4px;
            }

            /* Two Column Layout */
            .two-column {
                display: flex;
                gap: 15px;
                page-break-inside: avoid;
            }

            .col {
                flex: 1;
            }

            .field-group {
                margin-bottom: 8px;
            }

            .field-label {
                font-weight: 700;
                color: #1a73e8;
                font-size: 12px;
                text-transform: uppercase;
                margin-bottom: 2px;
                letter-spacing: 0.3px;
            }

            .field-value {
                color: #333;
                padding: 4px 6px;
                background: #f9f9f9;
                border-left: 3px solid #1a73e8;
                font-size: 13px;
            }

            /* Text Areas */
            .text-area {
                margin-bottom: 10px;
            }

            .text-area-label {
                font-weight: 700;
                color: #1a73e8;
                font-size: 12px;
                text-transform: uppercase;
                margin-bottom: 4px;
                letter-spacing: 0.3px;
            }

            .text-area-content {
                padding: 8px 10px;
                background: #f9f9f9;
                border-left: 3px solid #1a73e8;
                font-size: 13px;
                line-height: 1.5;
            }

            /* Table Styles */
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 8px;
                page-break-inside: avoid;
            }

            table thead {
                background: #e8f0fe;
                border-bottom: 2px solid #1a73e8;
            }

            table th {
                padding: 8px 10px;
                text-align: left;
                font-weight: 700;
                font-size: 12px;
                color: #1a73e8;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            table td {
                padding: 8px 10px;
                border-bottom: 1px solid #e0e0e0;
                font-size: 13px;
            }

            table tbody tr:nth-child(odd) {
                background: #f9f9f9;
            }

            /* Image Styles */
            .images-section {
                margin: 20px 0;
                page-break-inside: avoid;
            }

            .images-container {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 15px;
                margin-top: 12px;
                page-break-inside: avoid;
            }

            .image-wrapper {
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .image-wrapper img {
                width: 100%;
                height: 180px;
                object-fit: cover;
                border: 2px solid #1a73e8;
                border-radius: 4px;
                background: white;
                padding: 4px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }

            .image-caption {
                font-size: 11px;
                color: #666;
                margin-top: 6px;
                font-weight: 500;
                text-align: center;
            }

            /* Signature Section */
            .signature-area {
                display: flex;
                justify-content: space-between;
                margin-top: 60px;
                page-break-inside: avoid;
            }

            .signature-box {
                flex: 1;
                text-align: center;
                padding: 0 20px;
            }

            .signature-label {
                font-size: 11px;
                font-weight: 700;
                color: #1a73e8;
                text-transform: uppercase;
                margin-bottom: 20px;
                letter-spacing: 0.5px;
            }

            .signature-image {
                min-height: 70px;
                margin-bottom: 12px;
                display: flex;
                align-items: flex-end;
                justify-content: center;
            }

            .signature-image img {
                max-height: 60px;
                max-width: 100%;
            }

            .signature-line {
                border-top: 2px solid #000;
                width: 100%;
                margin: 0 auto 6px;
                display: block;
            }

            .signature-name {
                font-weight: 700;
                color: #333;
                font-size: 13px;
                margin-bottom: 2px;
            }

            .signature-title {
                font-size: 11px;
                color: #666;
                font-style: italic;
            }

            /* Status Badge */
            .status-badge {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 3px;
                font-weight: 600;
                font-size: 12px;
            }

            .status-operational {
                background: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }

            .status-not-operational {
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }

            /* Print Specific */
            @media print {
                body {
                    background: white;
                    margin: 0;
                    padding: 0;
                }

                .print-container {
                    box-shadow: none;
                    margin: 0;
                    padding: 0.5in;
                    page-break-inside: avoid;
                }

                .section {
                    page-break-inside: avoid;
                }

                .images-container {
                    page-break-inside: avoid;
                }

                .signature-area {
                    page-break-inside: avoid;
                }

                .no-print {
                    display: none !important;
                }

                /* Hide scrollbars and borders */
                ::-webkit-scrollbar {
                    display: none;
                }
            }

            /* Screen Preview */
            @media screen {
                .print-container {
                    max-width: 8.5in;
                    margin: 20px auto;
                    border: 1px solid #ddd;
                    padding: 0.75in;
                }

                .no-print {
                    display: block;
                    background: #f0f0f0;
                    padding: 15px;
                    text-align: center;
                    margin-bottom: 20px;
                    border-radius: 4px;
                }

                .btn-print, .btn-close {
                    padding: 12px 24px;
                    margin: 0 5px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 14px;
                    font-weight: 600;
                    transition: all 0.3s;
                }

                .btn-print {
                    background: #1a73e8;
                    color: white;
                }

                .btn-print:hover {
                    background: #1765cc;
                }

                .btn-close {
                    background: #f0f0f0;
                    color: #333;
                }

                .btn-close:hover {
                    background: #e0e0e0;
                }
            }
        </style>
    </head>
    <body>
        <div class='no-print'>
            <button class='btn-print' onclick='window.print()'>
                <i class='fas fa-print'></i> Print Report
            </button>
            <button class='btn-close' onclick='window.close()'>
                <i class='fas fa-times'></i> Close
            </button>
        </div>

        <div class='print-container'>
            <!-- Header -->
            <div class='header'>
                <div class='logo-section'>
                    <img src='" . asset('images/logo.png') . "' alt='Company Logo'>
                </div>
                <div class='report-title'>
                    <h1>SERVICE REPORT</h1>
                    <p><span class='report-id'>Report ID: #{$serviceRecord->id}</span></p>
                    <p>Date: " . $serviceRecord->service_date->format('F j, Y \\a\\t h:i A') . "</p>
                </div>
            </div>

            <!-- Machine Details -->
            <div class='section'>
                <div class='section-title'>Machine Details</div>
                <div class='section-content'>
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
            </div>

            <!-- Service Information -->
            <div class='section'>
                <div class='section-title'>Service Information</div>
                <div class='section-content'>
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
            </div>

            <!-- Service Details -->
            <div class='section'>
                <div class='section-title'>Service Details</div>
                <div class='section-content'>
                    <div class='text-area'>
                        <div class='text-area-label'>Identification / Verification</div>
                        <div class='text-area-content'>" . nl2br(htmlspecialchars($serviceRecord->identification_verification ?? 'N/A')) . "</div>
                    </div>
                    <div class='text-area'>
                        <div class='text-area-label'>Root Cause / Findings</div>
                        <div class='text-area-content'>" . nl2br(htmlspecialchars($serviceRecord->root_cause_findings ?? 'N/A')) . "</div>
                    </div>
                    <div class='text-area'>
                        <div class='text-area-label'>Action Taken</div>
                        <div class='text-area-content'>" . nl2br(htmlspecialchars($serviceRecord->action_taken ?? 'N/A')) . "</div>
                    </div>
                    <div class='text-area'>
                        <div class='text-area-label'>Recommendations</div>
                        <div class='text-area-content'>{$recommendations}</div>
                    </div>
                </div>
            </div>

            <!-- Parts Replaced -->
            " . (!empty($partsReplaced) ? "
            <div class='section'>
                <div class='section-title'>Parts Replaced</div>
                <div class='section-content'>
                    <table>
                        <thead>
                            <tr>
                                <th style='width: 10%'>Qty</th>
                                <th style='width: 50%'>Particulars</th>
                                <th style='width: 40%'>SI/DR No.</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$partsReplaced}
                        </tbody>
                    </table>
                </div>
            </div>
            " : "") . "

            <!-- Images Sections -->
            {$beforeImagesHtml}
            {$afterImagesHtml}
            {$serviceImagesHtml}
            {$calibrationImagesHtml}

            <!-- Signatures -->
            {$signatureHtml}
        </div>

        <script>
            // Auto-print on load (optional - comment out if not needed)
            // window.addEventListener('load', function() {
            //     setTimeout(function() {
            //         window.print();
            //     }, 500);
            // });
        </script>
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
                <img src='{$imageUrl}' alt='{$title} - Image " . ($index + 1) . "' onerror='this.style.display=\"none\"'>
                <div class='image-caption'>Image " . ($index + 1) . "</div>
            </div>";
    }

    return "
    <div class='images-section'>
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
                .report { page-break-after: always; margin-bottom: 30px; border: 1px solid #ccc; padding: 20px; }
                .header {
                    position: relative;
                    text-align: center;         
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                    margin-bottom: 20px;
                }

                .header .logo {
                    position: absolute;
                    left: 0;
                    top: 50%;
                    transform: translateY(-50%); /* vertically center logo */
                }

                .header .logo img {
                    width: 100px; 
                    height: auto;
                }  

                .header .report-details {
                    display: inline-block;
                    text-align: center;
                }

                .section { margin-bottom: 15px; }
                .section-title { background: #f0f0f0; padding: 5px; font-weight: bold; }
                .row { display: flex; margin-bottom: 5px; }
                .col { flex: 1; padding: 2px; }

                /* Image grid */
                .service-images {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 10px;
                    margin-top: 10px;
                }
                .service-images .image-item img {
                    width: 180px;
                    height: auto;
                    border: 1px solid #ccc;
                    padding: 5px;
                    background: #fff;
                }

                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class='no-print' style='text-align: center; margin-bottom: 20px;'>
                <button onclick='window.print()' style='padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer;'>Print All Reports</button>
                <button onclick='window.close()' style='padding: 10px 20px; background: #6c757d; color: white; border: none; cursor: pointer; margin-left: 10px;'>Close</button>
            </div>
        ";

        foreach ($serviceRecords as $record) {
            $serviceTypes = is_array($record->service_type) 
                ? implode(', ', $record->service_type)
                : $record->service_type;

            // Build service images if they exist
            $imagesHtml = "";
            if (!empty($record->service_images) && is_array($record->service_images)) {
                foreach ($record->service_images as $image) {
                    $imageUrl = asset('storage/' . $image);
                    $imagesHtml .= "<div class='image-item'><img src='{$imageUrl}'></div>";
                }
                $imagesHtml = "<div class='section'>
                                <div class='section-title'>SERVICE IMAGES</div>
                                <div class='service-images'>{$imagesHtml}</div>
                            </div>";
            }

            $html .= "
            <div class='report'>
                <div class='header'>
                    <div class='logo'>
                        <img src='" . asset('images/logo.png') . "' alt='Company Logo'>
                    </div>
                    <div class='report-details'>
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
                        <div class='col'><strong>Serial No:</strong> {$record->machine->serial_number}</div>
                        <div class='col'><strong>Engineer:</strong> {$record->service_engineer}</div>
                    </div>
                </div>

                <div class='section'>
                    <div class='section-title'>SERVICE INFORMATION</div>
                    <p><strong>Type:</strong> {$serviceTypes}</p>
                    <p><strong>Status:</strong> {$record->equipment_status}</p>
                    <p><strong>Findings:</strong> " . Str::limit($record->root_cause_findings, 100) . "</p>
                    <p><strong>Action:</strong> " . Str::limit($record->action_taken, 100) . "</p>
                </div>

                {$imagesHtml}
            </div>
            ";
        }

        $html .= "
            <script>
                window.onload = function() {
                    window.print();
                };
            </script>
        </body>
        </html>
        ";

        return $html;
    }
    private function processImageData($image, $directory)
{
    try {
        // If it's an UploadedFile
        if ($image instanceof \Illuminate\Http\UploadedFile) {
            return $image->store($directory, 'public');
        }

        // If it's a base64 string
        if (is_string($image) && strpos($image, 'data:image') === 0) {
            // Extract base64 data
            $imageData = explode(',', $image);
            if (count($imageData) !== 2) {
                throw new \Exception('Invalid base64 image format');
            }

            $decodedImage = base64_decode($imageData[1], true);
            if ($decodedImage === false) {
                throw new \Exception('Failed to decode base64 image');
            }

            // Determine file extension
            $extension = 'png';
            if (preg_match('/^data:image\/(\w+);/', $image, $matches)) {
                $extension = strtolower($matches[1]);
            }

            // Generate filename
            $filename = time() . '_' . uniqid() . '.' . $extension;

            // Create directory if needed
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory, 0755, true);
            }

            // Store image
            $path = $directory . '/' . $filename;
            Storage::disk('public')->put($path, $decodedImage);

            \Log::info('Image stored from base64', [
                'path' => $path,
                'size' => strlen($decodedImage)
            ]);

            return $path;
        }

        // If it's already a string path (shouldn't happen, but handle it)
        if (is_string($image)) {
            \Log::warning('Unknown image format received', ['image' => substr($image, 0, 50)]);
            return null;
        }

        return null;

    } catch (\Exception $e) {
        \Log::error('Error processing image: ' . $e->getMessage());
        return null;
    }
}
public function uploadBase64Image(Request $request) {
    try {
        $request->validate([
            'image' => 'required|string',
            'category' => 'required|in:before,after,service,calibration',
            'machine_id' => 'required|integer',
            'filename' => 'required|string'
        ]);

        $base64Image = $request->input('image');
        $category = $request->input('category');
        $machineId = $request->input('machine_id');
        $filename = $request->input('filename');

        // Validate base64 string
        if (!preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
            throw new \Exception('Invalid base64 format');
        }

        // Extract base64 data
        $base64Data = substr($base64Image, strpos($base64Image, ',') + 1);
        $decodedData = base64_decode($base64Data, true);

        if ($decodedData === false) {
            throw new \Exception('Failed to decode image');
        }

        // Max 3MB per image (strict limit to prevent POST overflow)
        $maxSize = 3 * 1024 * 1024;
        if (strlen($decodedData) > $maxSize) {
            throw new \Exception('Image exceeds 3MB limit. Current: ' . round(strlen($decodedData) / 1024 / 1024, 2) . 'MB');
        }

        $directory = "service-reports/{$category}";

        // Create directory
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory, 0755, true);
        }

        $path = $directory . '/' . $filename;
        
        // Store file
        Storage::disk('public')->put($path, $decodedData);

        \Log::info('Base64 image uploaded', [
            'path' => $path,
            'category' => $category,
            'size_mb' => round(strlen($decodedData) / 1024 / 1024, 2),
            'machine_id' => $machineId
        ]);

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => Storage::url($path),
            'message' => 'Image uploaded'
        ]);

    } catch (\Exception $e) {
        \Log::error('Base64 image upload error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to upload image: ' . $e->getMessage()
        ], 500);
    }
}
}