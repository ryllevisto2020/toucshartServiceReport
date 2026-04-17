@extends('layouts.app')
<style>
    /* Improved upload area styling */
    .upload-area {
        position: relative;
        transition: all 0.3s ease;
    }
    
    .upload-area:hover {
        border-color: #3b82f6;
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .upload-area input[type="file"] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 10;
    }
    
    /* Image preview styling */
    .image-preview-item {
        position: relative;
        overflow: hidden;
        border-radius: 0.5rem;
        border: 1px solid #e5e7eb;
        background-color: #f9fafb;
        transition: all 0.3s ease;
    }
    .swal2-container {
            z-index: 99999 !important;
        }

        #service-modal {
            z-index: 1000;
        }

        #service-modal.hidden {
            display: none !important;
        }

        /* Prevent multiple modals */
        .swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown) {
            overflow: hidden !important;
        }

        /* Disabled button styling */
        button[type="submit"]:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    
    .image-preview-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }
    
    .image-preview-item img {
        transition: transform 0.3s ease;
    }
    
    .image-preview-item:hover img {
        transform: scale(1.05);
    }
    
    /* Upload status indicator */
    .upload-status {
        animation: fadeIn 0.3s ease;
        background-color: rgba(34, 197, 94, 0.1);
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        display: inline-block;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Remove button styling */
    .remove-image-btn {
        transition: all 0.2s ease;
        z-index: 20;
    }
    
    .remove-image-btn:hover {
        transform: scale(1.2);
    }

    /* Signature pad styling */
    #signature-pad {
        background-color: #ffffff !important;
        border: 1px solid #d1d5db !important;
        border-radius: 0.5rem;
        cursor: crosshair;
    }

    /* Signature Preview */
    #signature-image {
        max-width: 100%;
        height: auto;
        background-color: white;
        padding: 8px;
        border: 1px solid #e5e7eb;
        border-radius: 0.375rem;
    }

    /* Make sure signature displays properly in print */
    @media print {
        #signature-image {
            background-color: white !important;
            border: 1px solid #000 !important;
        }
    }
</style>
@section('content')
<main class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Page Title -->
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">TouchStar Medical Machines</h2>
            <p class="text-gray-600">Service Reports</p>
        </div>
    </div>
     <div class="flex justify-end mb-4">
        <div class="inline-flex rounded-md shadow-sm" role="group">
            <button id="card-view-btn" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-l-md border border-blue-600 hover:bg-blue-700 focus:z-10 focus:ring-2 focus:ring-blue-500">
                <i class="fas fa-th-large mr-1"></i> Card View
            </button>
            <button id="table-view-btn" class="px-4 py-2 text-sm font-medium text-blue-600 bg-white rounded-r-md border border-blue-600 hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-2 focus:ring-blue-500">
                <i class="fas fa-table mr-1"></i> Table View
            </button>
        </div>
    </div>
    
    <!-- Simple Search Form -->
   <form method="GET" action="{{ route('service.report') }}" id="service-filter-form" class="bg-white rounded-lg shadow p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Status Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" onchange="handleFilterChange()">
                    <option value="">All Statuses</option>
                    <option value="Operational" {{ request('status') == 'Operational' ? 'selected' : '' }}>Operational</option>
                    <option value="Maintenance" {{ request('status') == 'Maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="Standby" {{ request('status') == 'Standby' ? 'selected' : '' }}>Standby</option>
                    <option value="Not Operational" {{ request('status') == 'Not Operational' ? 'selected' : '' }}>Not Operational</option>
                </select>
            </div>

            <!-- Location Filter with Searchable Dropdown -->
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                <button type="button" id="location-trigger" class="w-full px-3 py-2 rounded-md border border-gray-300 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all text-left flex items-center justify-between hover:border-gray-400">
                    <span id="location-display">Select Location</span>
                    <span class="text-gray-400">▼</span>
                </button>
                
                <!-- Searchable Dropdown -->
                <div id="location-dropdown" class="hidden absolute top-full left-0 right-0 mt-1 bg-white border border-gray-300 rounded-md shadow-lg z-50">
                    <!-- Search Input -->
                    <div class="p-3 border-b border-gray-300 sticky top-0 bg-white">
                        <input type="text" id="location-search-input" placeholder="Search locations..." 
                            class="w-full px-3 py-2 rounded border border-gray-300 text-sm text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            autocomplete="off">
                    </div>
                    
                    <!-- Options List -->
                    <div id="location-options-container" class="max-h-48 overflow-y-auto">
                        <button type="button" data-value="" class="location-option w-full text-left px-4 py-2.5 hover:bg-blue-50 text-gray-700 text-sm border-b border-gray-100">
                            ✓ All Locations
                        </button>
                        @if(isset($locations))
                            @foreach($locations as $location)
                                <button type="button" data-value="{{ $location }}" class="location-option w-full text-left px-4 py-2.5 hover:bg-blue-50 text-gray-700 text-sm border-b border-gray-100">
                                    📍 {{ $location }}
                                </button>
                            @endforeach
                        @endif
                    </div>
                </div>
                
                <!-- Hidden select for form submission -->
                <select name="location" id="location-filter" class="hidden">
                    <option value="">All Locations</option>
                    @if(isset($locations))
                        @foreach($locations as $location)
                            <option value="{{ $location }}" {{ request('location') == $location ? 'selected' : '' }}>
                                {{ $location }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <!-- Serial Number Search -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Serial Number</label>
                <div class="relative">
                    <input type="text" name="serial_search" id="serial-search" placeholder="Search serial..." 
                        value="{{ request('serial_search') }}"
                        class="w-full px-3 py-2 rounded-md border border-gray-300 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                        autocomplete="off">
                    @if(request('serial_search'))
                        <button type="button" onclick="clearSerialSearch()" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            ✕
                        </button>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md font-medium transition-all">
                    <i class="fas fa-search mr-2"></i> Search
                </button>
                <a href="{{ route('service.report') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-md font-medium transition-all">
                    <i class="fas fa-undo-alt mr-2"></i> Reset
                </a>
            </div>
        </div>

        <!-- Active Filters Display -->
        @if(request('status') || request('location') || request('serial_search'))
            <div class="mt-4 pt-4 border-t border-gray-200">
                <p class="text-sm text-gray-600 mb-2">Active Filters:</p>
                <div class="flex flex-wrap gap-2">
                    @if(request('status'))
                        <span class="inline-flex items-center gap-2 px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">
                            Status: {{ request('status') }}
                            <a href="{{ route('service.report', array_merge(request()->query(), ['status' => null])) }}" class="hover:text-blue-900">✕</a>
                        </span>
                    @endif
                    @if(request('location'))
                        <span class="inline-flex items-center gap-2 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-medium">
                            Location: {{ request('location') }}
                            <a href="{{ route('service.report', array_merge(request()->query(), ['location' => null])) }}" class="hover:text-green-900">✕</a>
                        </span>
                    @endif
                    @if(request('serial_search'))
                        <span class="inline-flex items-center gap-2 px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-sm font-medium">
                            Serial: {{ request('serial_search') }}
                            <a href="{{ route('service.report', array_merge(request()->query(), ['serial_search' => null])) }}" class="hover:text-purple-900">✕</a>
                        </span>
                    @endif
                </div>
            </div>
        @endif
    </form>

    @if($machines->count() > 0)
        <!-- Machine Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach($machines as $machine)
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                <div class="relative">
                    <img class="h-48 w-full object-cover" 
                        src="{{ $machine->image_path ? Storage::url($machine->image_path) : asset('machines/default-machine.jpg') }}" 
                        alt="{{ $machine->name }}">
                </div>
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ $machine->name }}</h3>
                            <p class="text-sm text-gray-500">ID: {{ $machine->serial_number }}</p>
                        </div>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            @if($machine->status == 'Operational') bg-green-100 text-green-800
                            @elseif($machine->status == 'Maintenance') bg-yellow-100 text-yellow-800
                            @elseif($machine->status == 'Standby') bg-blue-100 text-blue-800
                            @else bg-red-100 text-red-800 @endif">
                            {{ $machine->status }}
                        </span>
                    </div>
                    
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <div>
                            <p class="text-xs text-gray-500">Location</p>
                            <p class="text-sm font-medium">{{ $machine->client_location }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Last Service</p>
                            <p class="text-sm font-medium">{{ $machine->last_service_date->format('d M Y') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Next PMS</p>
                            <p class="text-sm font-medium 
                                @if($machine->next_service_date->isPast()) text-red-600
                                @elseif($machine->next_service_date->diffInDays(now()) <= 7) text-yellow-600
                                @else text-green-600 @endif">
                                {{ $machine->next_service_date->format('d M Y') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Region</p>
                            <p class="text-sm font-medium">{{ $machine->region }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex justify-between">
                        {{-- <button class="text-blue-600 hover:text-blue-900 view-details" 
                                data-machine-id="{{ $machine->id }}">
                            <i class="fas fa-eye mr-1"></i> Details
                        </button> --}}
                        <button class="text-green-600 hover:text-green-900 complete-service" 
                                data-machine-id="{{ $machine->id }}">
                            <i class="fas fa-wrench mr-1"></i> Complete Service
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6 rounded-b-lg shadow mt-6">
            {{ $machines->appends(request()->query())->links() }}
        </div>
    @else
        <div class="bg-white rounded-lg shadow p-8 text-center">
            <div class="text-gray-400 text-6xl mb-4">
                <i class="fas fa-tools"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No machines found</h3>
            <p class="text-gray-500 mb-4">No machines match your current search criteria.</p>
        </div>
    @endif
   
<div class="bg-white shadow rounded-lg overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Machine</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Service</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Next PMS</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($machines as $machine)
            <tr data-machine-id="{{ $machine->id }}">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <img class="h-10 w-10 rounded-full object-cover" 
                                src="{{ $machine->image_path ? Storage::url($machine->image_path) : asset('machines/default-machine.jpg') }}" 
                                alt="{{ $machine->name }}">
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-gray-900">{{ $machine->name }}</div>
                            <div class="text-sm text-gray-500">{{ $machine->model }}</div>
                            <div class="text-xs text-gray-400">{{ $machine->serial_number }}</div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">{{ $machine->client_location }}</div>
                    <div class="text-sm text-gray-500">{{ $machine->region }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        @if($machine->status == 'Operational') bg-green-100 text-green-800
                        @elseif($machine->status == 'Maintenance') bg-yellow-100 text-yellow-800
                        @elseif($machine->status == 'Standby') bg-blue-100 text-blue-800
                        @else bg-red-100 text-red-800 @endif">
                        {{ $machine->status }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    {{ $machine->last_service_date ? $machine->last_service_date->format('d M Y') : 'Never' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="text-sm
                        @if($machine->next_service_date && $machine->next_service_date->isPast()) text-red-600
                        @elseif($machine->next_service_date && $machine->next_service_date->diffInDays(now()) <= 7) text-yellow-600
                        @else text-green-600 @endif">
                        {{ $machine->next_service_date ? $machine->next_service_date->format('d M Y') : 'Not scheduled' }}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                   <button class="text-green-600 hover:text-green-900 complete-service" 
                                data-machine-id="{{ $machine->id }}">
                            <i class="fas fa-wrench mr-1"></i> 
                    </button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

    <!-- Modern Service Modal -->
   <div id="service-modal" class="fixed z-50 inset-0 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Backdrop -->
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-900/70 backdrop-blur-sm"></div>
        </div>

        <!-- Modal Container -->
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold text-white">Complete Service Report</h3>
                        <p class="mt-1 text-blue-100 text-sm">Fill out the required fields to complete the service report</p>
                    </div>
                    <button type="button" onclick="closeServiceModal()" class="text-white/80 hover:text-white focus:outline-none transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>

                </div>
            </div>
            
            <!-- Form -->
            <form id="service-form" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="machine-id" name="machine_id" value="">
                
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Left Column -->
                        <div class="space-y-6">
                            <!-- Service Type -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">Type of Service <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" name="service_type[]" value="PMS" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">PMS</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" name="service_type[]" value="Troubleshooting" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">Troubleshooting</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" name="service_type[]" value="Installation" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">Installation</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" name="service_type[]" value="Warranty" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">Warranty</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" name="service_type[]" value="Calibration" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">Calibration</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="checkbox" id="others-checkbox" class="rounded text-blue-600 focus:ring-blue-500">
                                        <span class="ml-3 text-sm font-medium">Others</span>
                                    </label>
                                </div>

                                <!-- Hidden input for Others -->
                                <div id="others-input" class="mt-3 hidden">
                                    <input type="text" 
                                        name="service_type[]" 
                                        placeholder="Please specify..." 
                                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                </div>
                            </div>

                            <!-- Identification -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-2">Identification/Verification <span class="text-red-500">*</span></label>
                                <textarea name="identification" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="Enter identification details..." required></textarea>
                            </div>

                            <!-- Root Cause -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-2">Root Cause/Findings <span class="text-red-500">*</span></label>
                                <textarea name="root_cause" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="Describe the root cause..." required></textarea>
                            </div>

                            <!-- Action Taken -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-2">Action Taken <span class="text-red-500">*</span></label>
                                <textarea name="action_taken" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="Describe actions taken..." required></textarea>
                            </div>
                        </div>
                        

                        <!-- Right Column -->
                        <div class="space-y-6">
                             <!-- Equipment Status -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">Equipment Status <span class="text-red-500">*</span></label>
                                <div class="flex space-x-6">
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="radio" name="equipment_status" value="Operational" class="text-blue-600 focus:ring-blue-500" required>
                                        <span class="ml-3 text-sm font-medium">Operational</span>
                                    </label>
                                    <label class="flex items-center p-3 rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer">
                                        <input type="radio" name="equipment_status" value="Not Operational" class="text-blue-600 focus:ring-blue-500" required>
                                        <span class="ml-3 text-sm font-medium">Not Operational</span>
                                    </label>
                                </div>
                            </div>
                            <!-- Recommendations -->

                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-2">Recommendations</label>
                                <textarea name="recommendations" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="Enter recommendations..."></textarea>
                            </div>

                            <!-- Parts Replaced -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">Parts Replaced</label>
                                <div id="parts-container" class="space-y-3">
                                    <div class="grid grid-cols-3 gap-3">
                                        <input type="number" name="qty[]" placeholder="Qty" class="px-3 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                        <input type="text" name="particulars[]" placeholder="Particulars" class="px-3 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                        <input type="text" name="si_dr_no[]" placeholder="S.I./D.R. No." class="px-3 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                                    </div>
                                </div>
                                <button type="button" id="add-part" class="mt-3 flex items-center text-sm font-medium text-blue-600 hover:text-blue-700 transition-colors">
                                    <i class="fas fa-plus-circle mr-2"></i> Add Another Part
                                </button>
                            </div>

                            <!-- Before Images -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">
                                    <i class="fas fa-camera mr-2 text-blue-500"></i> Before Images
                                    <span class="text-xs text-gray-500 ml-1">(Max 5 images)</span>
                                </label>
                                
                                <div id="before-upload-area" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 hover:bg-blue-50/30 transition-all cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                    <div class="flex flex-col sm:flex-row justify-center text-sm text-gray-600">
                                        <span class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                                            Click to upload or drag and drop
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">PNG, JPG, GIF up to 20MB each</p>
                                    <div id="before-upload-status" class="text-xs text-green-600 mt-2 hidden upload-status">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span class="count">0</span> files ready
                                    </div>
                                    <input id="before-images" name="before_images[]" type="file" class="hidden" multiple accept="image/*">
                                </div>
                                <div id="before-image-preview" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                            </div>

                            <!-- After Images -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">
                                    <i class="fas fa-camera mr-2 text-blue-500"></i> After Images
                                    <span class="text-xs text-gray-500 ml-1">(Max 5 images)</span>
                                </label>
                                
                                <div id="after-upload-area" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 hover:bg-blue-50/30 transition-all cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                    <div class="flex flex-col sm:flex-row justify-center text-sm text-gray-600">
                                        <span class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                                            Click to upload or drag and drop
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">PNG, JPG, GIF up to 20MB each</p>
                                    <div id="after-upload-status" class="text-xs text-green-600 mt-2 hidden upload-status">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span class="count">0</span> files ready
                                    </div>
                                    <input id="after-images" name="after_images[]" type="file" class="hidden" multiple accept="image/*">
                                </div>
                                <div id="after-image-preview" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                            </div>

                            <!-- Service Images -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">
                                    <i class="fas fa-camera mr-2 text-blue-500"></i> Service Images
                                    <span class="text-xs text-gray-500 ml-1">(Max 10 images)</span>
                                </label>
                                
                                <div id="service-upload-area" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 hover:bg-blue-50/30 transition-all cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                    <div class="flex flex-col sm:flex-row justify-center text-sm text-gray-600">
                                        <span class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                                            Click to upload or drag and drop
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">PNG, JPG, GIF up to 20MB each</p>
                                    <div id="service-upload-status" class="text-xs text-green-600 mt-2 hidden upload-status">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span class="count">0</span> files ready
                                    </div>
                                    <input id="service-images" name="images[]" type="file" class="hidden" multiple accept="image/*">
                                </div>
                                <div id="service-image-preview" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                            </div>

                            <!-- Calibration Images -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-800 mb-3">
                                    <i class="fas fa-camera mr-2 text-blue-500"></i> Calibration Images
                                    <span class="text-xs text-gray-500 ml-1">(Max 10 images)</span>
                                </label>
                                
                                <div id="calibration-upload-area" class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 hover:bg-blue-50/30 transition-all cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                    <div class="flex flex-col sm:flex-row justify-center text-sm text-gray-600">
                                        <span class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                                            Click to upload or drag and drop
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">PNG, JPG, GIF up to 20MB each</p>
                                    <div id="calibration-upload-status" class="text-xs text-green-600 mt-2 hidden upload-status">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span class="count">0</span> files ready
                                    </div>
                                    <input id="calibration-images" name="calibration_images[]" type="file" class="hidden" multiple accept="image/*">
                                </div>
                                <div id="calibration-image-preview" class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Signature Section -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <label class="block text-sm font-semibold text-gray-800 mb-4">
                            <i class="fas fa-signature mr-2 text-blue-500"></i> MedTech E-Signature <span class="text-red-500">*</span>
                        </label>
                        
                        <!-- Signature Capture Area -->
                        <div class="border border-gray-300 rounded-xl p-5 bg-white">
                            <div class="flex flex-col space-y-4">
                                <!-- Signature Canvas -->
                                <div class="border border-gray-300 rounded-lg bg-white overflow-hidden">
                                    <canvas id="signature-pad" class="w-full h-32 touch-none bg-white"></canvas>
                                </div>
                                
                                <!-- Signature Controls -->
                                <div class="flex space-x-3">
                                    <button type="button" id="clear-signature" class="flex-1 py-2.5 px-4 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition-colors">
                                        <i class="fas fa-eraser mr-2"></i> Clear
                                    </button>
                                    <button type="button" id="undo-signature" class="flex-1 py-2.5 px-4 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition-colors">
                                        <i class="fas fa-undo mr-2"></i> Undo
                                    </button>
                                </div>
                                
                                <!-- Signature Preview -->
                                <div id="signature-preview" class="hidden">
                                    <p class="text-sm text-gray-600 mb-2">Signature Preview:</p>
                                    <div class="border border-gray-300 rounded-lg p-3 bg-white">
                                        <img id="signature-image" class="max-h-12 mx-auto" alt="Signature preview">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hidden input to store signature data -->
                        <input type="hidden" id="signature-data" name="medtech_signature" required>
                    </div>

                    <!-- Personnel Section -->
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <label class="block text-sm font-semibold text-gray-800 mb-2">
            <i class="fas fa-user-check mr-2 text-blue-500"></i> Approved By (MedTech) <span class="text-red-500">*</span>
        </label>
        <input type="text" name="approved_by" placeholder="Enter name of MedTech approver" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" required>
        <p class="text-xs text-gray-500 mt-2">The person who will approve this service report</p>
    </div>
    <div>
        <label class="block text-sm font-semibold text-gray-800 mb-2">
            <i class="fas fa-user-cog mr-2 text-blue-500"></i> Service Engineer
        </label>
        <div class="w-full px-4 py-3 rounded-lg border border-gray-300 bg-gray-50">
            <div class="text-gray-700 font-medium">
                {{ auth()->user()->first_name }} {{ auth()->user()->last_name }}
            </div>
            <div class="text-xs text-gray-500 mt-1">
                <i class="fas fa-building mr-1"></i> {{ auth()->user()->department ?? 'No Department' }}
            </div>
        </div>
        <!-- Hidden fields for form submission -->
        <input type="hidden" 
            name="service_engineer" 
            value="{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}">
        <input type="hidden" 
            name="service_engineer_department" 
            value="{{ auth()->user()->department }}">
    </div>
</div>
                </div>

                <!-- Footer -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div id="draft-status-indicator"></div>
                    
                    <div class="flex flex-col sm:flex-row justify-between items-center space-y-3 sm:space-y-0 sm:space-x-3">
                        <div class="flex space-x-2">
                            <button type="button" id="save-draft-btn" 
                                    class="px-4 py-2 border border-yellow-300 text-yellow-700 bg-yellow-50 rounded-lg font-medium hover:bg-yellow-100 hover:border-yellow-400 transition-all">
                                <i class="fas fa-save mr-2"></i>Save Draft
                            </button>
                            
                            <button type="button" id="clear-draft-btn" 
                                    class="px-4 py-2 border border-gray-300 text-gray-700 bg-gray-50 rounded-lg font-medium hover:bg-gray-100 transition-all hidden">
                                <i class="fas fa-times mr-2"></i>Clear Draft
                            </button>
                        </div>
                        
                        <div class="flex space-x-2">
                            <button type="button" onclick="closeServiceModal()" 
                                    class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-all">
                                Cancel
                            </button>
                                                        
                            <button type="submit" id="submit-service-btn" 
                                    class="px-4 py-2 bg-gradient-to-r from-green-600 to-emerald-700 border border-transparent rounded-lg text-white font-medium hover:from-green-700 hover:to-emerald-800 focus:outline-none focus:ring-2 focus:ring-green-500 shadow-md transition-all">
                                <i class="fas fa-check-circle mr-2"></i>Complete Service
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
</main>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/offline.js') }}"></script>
<script src="{{ asset('js/savedraft.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/draft.css') }}">

<script>
    // ============================================
// SERVICE MANAGER - COMPLETE AND FIXED VERSION
// ============================================

class ServiceManager {
    constructor() {
        this.currentMachineId = null;
        this.maxImageSize = 500 * 1024; // 500KB per image (compressed)
        this.maxTotalSize = 5 * 1024 * 1024; // 5MB total
        this.allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        this.partRowCount = 0;
        
        // E-Signature properties
        this.signatureCanvas = null;
        this.signatureCtx = null;
        this.signaturePaths = [];
        this.signatureCurrentPath = [];
        this.signatureDrawing = false;
        
        // Image upload tracking
        this.imageUploads = {
            before: { files: [], previews: [] },
            after: { files: [], previews: [] },
            service: { files: [], previews: [] },
            calibration: { files: [], previews: [] }
        };
        
        this.init();
    }

    // ===== INITIALIZATION =====
    init() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
        } else {
            this.setupEventListeners();
        }
    }

    setupEventListeners() {
        this.setupViewToggle();
        this.setupModalTriggers();
        this.setupImageUpload();
        this.setupPartsManagement();
        this.setupFormSubmission();
        this.setupESignature();
        this.setupOthersOption();
        this.setupImagePreviews();
    }

    // ===== VIEW TOGGLE =====
    setupViewToggle() {
        const cardViewBtn = document.getElementById('card-view-btn');
        const tableViewBtn = document.getElementById('table-view-btn');
        const cardContainer = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2');
        const tableContainer = document.querySelector('.bg-white.shadow.rounded-lg.overflow-hidden');

        if (!cardViewBtn || !tableViewBtn || !cardContainer || !tableContainer) return;

        // Initially show card view
        cardContainer.style.display = 'grid';
        tableContainer.style.display = 'none';
        
        cardViewBtn.addEventListener('click', () => {
            cardContainer.style.display = 'grid';
            tableContainer.style.display = 'none';
            
            cardViewBtn.classList.remove('text-blue-600', 'bg-white');
            cardViewBtn.classList.add('text-white', 'bg-blue-600');
            tableViewBtn.classList.remove('text-white', 'bg-blue-600');
            tableViewBtn.classList.add('text-blue-600', 'bg-white');
        });

        tableViewBtn.addEventListener('click', () => {
            cardContainer.style.display = 'none';
            tableContainer.style.display = 'block';
            
            tableViewBtn.classList.remove('text-blue-600', 'bg-white');
            tableViewBtn.classList.add('text-white', 'bg-blue-600');
            cardViewBtn.classList.remove('text-white', 'bg-blue-600');
            cardViewBtn.classList.add('text-blue-600', 'bg-white');
        });
    }

    // ===== OTHERS CHECKBOX =====
    setupOthersOption() {
        const othersCheckbox = document.getElementById('others-checkbox');
        const othersInput = document.getElementById('others-input');

        if (!othersCheckbox || !othersInput) return;

        othersCheckbox.addEventListener('change', () => {
            if (othersCheckbox.checked) {
                othersInput.classList.remove('hidden');
            } else {
                othersInput.classList.add('hidden');
                const input = othersInput.querySelector('input');
                if (input) input.value = '';
            }
        });
    }

    // ===== MODAL TRIGGERS =====
    setupModalTriggers() {
        document.querySelectorAll('.complete-service').forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.currentMachineId = button.dataset.machineId;
                this.openServiceModal();
            });
        });
    }

    // ===== IMPROVED IMAGE UPLOAD HANDLING =====
    setupImageUpload() {
        this.setupImageUploadArea('before-images', 'before-image-preview', 'before', 5);
        this.setupImageUploadArea('after-images', 'after-image-preview', 'after', 5);
        this.setupImageUploadArea('service-images', 'service-image-preview', 'service', 10);
        this.setupImageUploadArea('calibration-images', 'calibration-image-preview', 'calibration', 10);
    }

    setupImageUploadArea(inputId, previewId, category, maxImages) {
        const fileInput = document.getElementById(inputId);
        const uploadArea = document.getElementById(inputId.replace('-images', '-upload-area'));
        
        if (!fileInput || !uploadArea) return;

        // Handle file selection from input
        fileInput.addEventListener('change', (e) => {
            if (e.target.files && e.target.files.length > 0) {
                this.handleImageSelection(Array.from(e.target.files), previewId, category, maxImages);
                // Update status
                this.updateUploadStatus(category);
            }
        });

        // Click handler - click anywhere in upload area to open file picker
        uploadArea.addEventListener('click', (e) => {
            // Prevent triggering if clicking on preview items or remove buttons
            if (!e.target.closest('.image-preview-item') && !e.target.closest('.remove-image-btn')) {
                fileInput.click();
            }
        });

        // Drag and drop handlers
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.add('border-blue-400', 'bg-blue-50');
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('border-blue-400', 'bg-blue-50');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('border-blue-400', 'bg-blue-50');
            
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                this.handleImageSelection(Array.from(e.dataTransfer.files), previewId, category, maxImages);
                // Update status
                this.updateUploadStatus(category);
            }
        });
    }

    /**
     * Update upload status display
     */
    updateUploadStatus(category) {
        const statusElement = document.getElementById(category + '-upload-status');
        const countElement = statusElement ? statusElement.querySelector('.count') : null;
        
        if (statusElement && countElement) {
            const count = this.imageUploads[category].files.length;
            if (count > 0) {
                countElement.textContent = count;
                statusElement.classList.remove('hidden');
            } else {
                statusElement.classList.add('hidden');
            }
        }
    }

    /**
     * Improved image selection handler - Instant preview version
     */
    async handleImageSelection(files, previewId, category, maxImages) {
        if (!files || files.length === 0) return;

        const previewContainer = document.getElementById(previewId);
        if (!previewContainer) return;

        // Count existing images
        const existingImages = this.imageUploads[category].files.length;
        const availableSlots = maxImages - existingImages;
        
        if (availableSlots <= 0) {
            this.showToast('warning', `Maximum ${maxImages} images reached for ${category}`, 3000);
            return;
        }

        // Process only the available slots
        const filesToProcess = files.slice(0, availableSlots);
        let successCount = 0;
        let failureCount = 0;
        const failedFiles = [];

        // Quick validation and preview
        for (let i = 0; i < filesToProcess.length; i++) {
            const file = filesToProcess[i];
            
            // Validate file type
            if (!this.allowedTypes.includes(file.type)) {
                failureCount++;
                failedFiles.push(`${file.name} - Invalid format`);
                continue;
            }

            // Validate file size (max 20MB)
            const maxFileSize = 20 * 1024 * 1024;
            if (file.size > maxFileSize) {
                failureCount++;
                failedFiles.push(`${file.name} - Too large (max 20MB)`);
                continue;
            }

            // Add to upload queue
            this.imageUploads[category].files.push(file);
            
            // Create immediate preview without compression
            const previewUrl = URL.createObjectURL(file);
            this.createImagePreview(file, previewUrl, previewContainer, category);
            
            successCount++;
        }

        // Show quick notification
        if (successCount > 0) {
            this.showToast('success', `${successCount} ${category} image(s) added`, 2000);
        }
        
        if (failureCount > 0) {
            this.showToast('warning', `${failureCount} ${category} image(s) failed`, 3000);
        }

        // Update total count
        this.updateUploadStatus(category);
    }

    /**
     * Create image preview immediately
     */
    createImagePreview(file, previewUrl, previewContainer, category) {
        const div = document.createElement('div');
        div.className = 'relative group image-preview-item';
        div.setAttribute('data-filename', file.name);
        div.setAttribute('data-category', category);
        
        div.innerHTML = `
            <div class="relative">
                <img src="${previewUrl}" 
                     class="h-24 w-full object-cover rounded-lg shadow-sm bg-gray-100" 
                     alt="Image preview"
                     loading="lazy">
                <div class="absolute top-1 right-1 bg-green-500 text-white rounded-full p-1" style="font-size: 10px;">
                    <i class="fas fa-check"></i>
                </div>
            </div>
            <div class="mt-1 text-xs text-gray-600 truncate">${file.name}</div>
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-opacity rounded-lg flex items-center justify-center">
                <button type="button" class="text-white hover:text-red-400 text-xl transition-colors remove-image-btn opacity-0 group-hover:opacity-100">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        `;
        
        const removeBtn = div.querySelector('.remove-image-btn');
        removeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.removeImagePreview(div, previewUrl, category);
        });
        
        // Store preview reference
        this.imageUploads[category].previews.push({ element: div, url: previewUrl, file: file });
        
        previewContainer.appendChild(div);
    }

    /**
     * Remove image preview
     */
    removeImagePreview(element, previewUrl, category) {
        const filename = element.getAttribute('data-filename');
        
        // Remove from upload queue
        const index = this.imageUploads[category].files.findIndex(f => f.name === filename);
        if (index > -1) {
            this.imageUploads[category].files.splice(index, 1);
        }
        
        // Remove from previews array
        const previewIndex = this.imageUploads[category].previews.findIndex(p => p.element === element);
        if (previewIndex > -1) {
            URL.revokeObjectURL(this.imageUploads[category].previews[previewIndex].url);
            this.imageUploads[category].previews.splice(previewIndex, 1);
        }
        
        // Remove element from DOM
        element.remove();
        
        // Update status
        this.updateUploadStatus(category);
        
        this.showToast('info', 'Image removed', 1500);
    }

    /**
     * Set up image preview management
     */
    setupImagePreviews() {
        // Handle clicks on preview container to prevent bubbling
        document.querySelectorAll('[id$="-image-preview"]').forEach(container => {
            container.addEventListener('click', (e) => {
                // Stop event bubbling to prevent triggering upload area click
                e.stopPropagation();
            });
        });
    }

    /**
     * Process images before form submission
     */
    async processImagesForSubmission() {
        const allProcessedImages = {
            before: [],
            after: [],
            service: [],
            calibration: []
        };

        // Process each category
        for (const [category, data] of Object.entries(this.imageUploads)) {
            if (data.files.length === 0) continue;

            // Show processing modal
            Swal.fire({
                title: 'Processing Images',
                html: `
                    <div class="text-center">
                        <div class="mb-4">
                            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
                        </div>
                        <p class="text-gray-600 mb-2">Processing ${data.files.length} ${category} image(s)...</p>
                        <div class="mt-4 bg-gray-200 rounded-full h-2.5">
                            <div id="${category}-progress-bar" class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <p id="${category}-progress-text" class="text-sm text-gray-500 mt-2">Starting...</p>
                    </div>
                `,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
            });

            try {
                for (let i = 0; i < data.files.length; i++) {
                    const file = data.files[i];
                    
                    // Update progress
                    const progressBar = document.getElementById(`${category}-progress-bar`);
                    const progressText = document.getElementById(`${category}-progress-text`);
                    
                    if (progressBar) {
                        const progressPercent = Math.round(((i + 1) / data.files.length) * 100);
                        progressBar.style.width = progressPercent + '%';
                    }
                    if (progressText) {
                        progressText.textContent = `Processing ${i + 1} of ${data.files.length}: ${file.name}`;
                    }

                    // Compress and process image
                    const compressedBase64 = await this.compressImageForUpload(file);
                    
                    if (compressedBase64) {
                        allProcessedImages[category].push(compressedBase64);
                    }
                }

                Swal.close();

            } catch (error) {
                console.error(`Error processing ${category} images:`, error);
                Swal.close();
                throw new Error(`Failed to process ${category} images: ${error.message}`);
            }
        }

        return allProcessedImages;
    }

    /**
     * Show toast notification
     */
    showToast(type, message, duration = 3000) {
        // Remove existing toast if any
        const existingToast = document.querySelector('.custom-toast');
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
        toast.className = `custom-toast fixed top-4 right-4 ${colors[type]} text-white px-4 py-3 rounded-lg shadow-lg z-50 transform transition-transform duration-300 translate-x-full`;
        toast.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-${icons[type]} mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.classList.remove('translate-x-full');
        }, 10);
        
        // Auto remove
        setTimeout(() => {
            toast.classList.add('translate-x-full');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    // ===== PARTS MANAGEMENT =====
    setupPartsManagement() {
        const addPartBtn = document.getElementById('add-part');
        if (addPartBtn) {
            addPartBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.addPartRow();
            });
        }
    }

    addPartRow() {
        const partsContainer = document.getElementById('parts-container');
        if (!partsContainer) return;

        this.partRowCount++;
        const newRow = document.createElement('div');
        newRow.className = 'grid grid-cols-3 gap-2 mb-2 part-row';
        newRow.setAttribute('data-row-id', this.partRowCount);
        
        newRow.innerHTML = `
            <input type="number" name="qty[]" placeholder="Qty" class="px-3 py-2 border border-gray-300 rounded-lg">
            <input type="text" name="particulars[]" placeholder="Particulars" class="px-3 py-2 border border-gray-300 rounded-lg">
            <div class="flex gap-2">
                <input type="text" name="si_dr_no[]" placeholder="S.I./D.R. No." class="flex-1 px-3 py-2 border border-gray-300 rounded-lg">
                <button type="button" class="text-red-600 hover:text-red-800 px-2 remove-part-btn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        const removeBtn = newRow.querySelector('.remove-part-btn');
        removeBtn.addEventListener('click', () => {
            newRow.remove();
        });
        
        partsContainer.appendChild(newRow);
    }

    // ===== E-SIGNATURE =====
    setupESignature() {
        this.signatureCanvas = document.getElementById('signature-pad');
        if (!this.signatureCanvas) return;

        this.signatureCtx = this.signatureCanvas.getContext('2d');
        const clearBtn = document.getElementById('clear-signature');
        const undoBtn = document.getElementById('undo-signature');

        this.resizeSignatureCanvas();

        // Set initial canvas background to white
        this.signatureCtx.fillStyle = '#ffffff';
        this.signatureCtx.fillRect(0, 0, this.signatureCanvas.width, this.signatureCanvas.height);
        
        this.signatureCtx.lineWidth = 2;
        this.signatureCtx.lineCap = 'round';
        this.signatureCtx.lineJoin = 'round';
        this.signatureCtx.strokeStyle = '#000000'; // Black ink
        
        // Set canvas background style
        this.signatureCanvas.style.backgroundColor = '#ffffff';
        this.signatureCanvas.style.border = '1px solid #ccc';

        // Touch events
        this.signatureCanvas.addEventListener('touchstart', (e) => {
            e.preventDefault();
            this.startSignatureDrawing(e);
        }, { passive: false });

        this.signatureCanvas.addEventListener('touchmove', (e) => {
            e.preventDefault();
            this.drawSignature(e);
        }, { passive: false });

        this.signatureCanvas.addEventListener('touchend', (e) => {
            e.preventDefault();
            this.stopSignatureDrawing();
        }, { passive: false });

        // Mouse events
        this.signatureCanvas.addEventListener('mousedown', (e) => this.startSignatureDrawing(e));
        this.signatureCanvas.addEventListener('mousemove', (e) => this.drawSignature(e));
        this.signatureCanvas.addEventListener('mouseup', () => this.stopSignatureDrawing());
        this.signatureCanvas.addEventListener('mouseout', () => this.stopSignatureDrawing());

        if (clearBtn) {
            clearBtn.addEventListener('click', () => this.clearSignature());
        }

        if (undoBtn) {
            undoBtn.addEventListener('click', () => this.undoSignature());
        }

        window.addEventListener('resize', () => this.resizeSignatureCanvas());
    }

    resizeSignatureCanvas() {
        if (!this.signatureCanvas || !this.signatureCtx) return;

        // Save current signature
        const tempImage = this.signatureCanvas.toDataURL();
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const rect = this.signatureCanvas.getBoundingClientRect();
        
        this.signatureCanvas.width = rect.width * ratio;
        this.signatureCanvas.height = rect.height * ratio;
        
        this.signatureCtx.scale(ratio, ratio);
        
        // Set white background
        this.signatureCtx.fillStyle = '#ffffff';
        this.signatureCtx.fillRect(0, 0, rect.width, rect.height);
        
        this.signatureCtx.lineWidth = 2;
        this.signatureCtx.lineCap = 'round';
        this.signatureCtx.lineJoin = 'round';
        this.signatureCtx.strokeStyle = '#000000';
        
        // Restore signature if it exists
        if (tempImage && !tempImage.includes('data:,')) {
            const img = new Image();
            img.onload = () => {
                this.signatureCtx.drawImage(img, 0, 0, rect.width, rect.height);
            };
            img.src = tempImage;
        }
    }

    startSignatureDrawing(e) {
        e.preventDefault();
        this.signatureDrawing = true;
        this.signatureCurrentPath = [];

        const pos = this.getSignaturePosition(e);
        this.signatureCurrentPath.push(pos);

        this.signatureCtx.beginPath();
        this.signatureCtx.moveTo(pos.x, pos.y);
    }

    drawSignature(e) {
        if (!this.signatureDrawing) return;
        e.preventDefault();

        const pos = this.getSignaturePosition(e);
        this.signatureCurrentPath.push(pos);

        this.signatureCtx.lineTo(pos.x, pos.y);
        this.signatureCtx.stroke();
    }

    stopSignatureDrawing() {
        if (!this.signatureDrawing) return;
        this.signatureDrawing = false;

        if (this.signatureCurrentPath.length > 0) {
            this.signaturePaths.push([...this.signatureCurrentPath]);
            this.saveSignature();
        }
    }

    getSignaturePosition(e) {
        const rect = this.signatureCanvas.getBoundingClientRect();
        let clientX, clientY;

        if (e.type.includes('touch')) {
            const touch = e.touches[0] || e.changedTouches[0];
            clientX = touch.clientX;
            clientY = touch.clientY;
        } else {
            clientX = e.clientX;
            clientY = e.clientY;
        }

        return {
            x: clientX - rect.left,
            y: clientY - rect.top
        };
    }

    saveSignature() {
        const signatureData = document.getElementById('signature-data');
        const signaturePreview = document.getElementById('signature-preview');
        const signatureImage = document.getElementById('signature-image');

        if (this.signaturePaths.length > 0) {
            try {
                // Create a temporary canvas to add white background
                const tempCanvas = document.createElement('canvas');
                const tempCtx = tempCanvas.getContext('2d');
                
                // Set same dimensions
                tempCanvas.width = this.signatureCanvas.width;
                tempCanvas.height = this.signatureCanvas.height;
                
                // Fill with white background
                tempCtx.fillStyle = '#ffffff';
                tempCtx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
                
                // Draw the signature
                tempCtx.drawImage(this.signatureCanvas, 0, 0);
                
                // Convert to data URL with white background
                const dataURL = tempCanvas.toDataURL('image/png'); // Use PNG to preserve transparency (but we have white bg)
                
                if (!dataURL.startsWith('data:image')) {
                    console.error('Invalid signature format');
                    return;
                }
                
                signatureData.value = dataURL;
                this.signatureCanvas.style.border = '';

                if (signatureImage && signaturePreview) {
                    signatureImage.src = dataURL;
                    signaturePreview.classList.remove('hidden');
                }
                
                console.log('✅ Signature saved with white background');
            } catch (error) {
                console.error('Error saving signature:', error);
                // Fallback to original method
                const dataURL = this.signatureCanvas.toDataURL('image/png');
                signatureData.value = dataURL;
            }
        } else {
            signatureData.value = '';
            if (signaturePreview) {
                signaturePreview.classList.add('hidden');
            }
        }
    }

    clearSignature() {
        if (!this.signatureCtx) return;

        // Clear canvas and set white background
        this.signatureCtx.fillStyle = '#ffffff';
        this.signatureCtx.fillRect(0, 0, this.signatureCanvas.width, this.signatureCanvas.height);
        
        // Reset drawing properties
        this.signatureCtx.lineWidth = 2;
        this.signatureCtx.lineCap = 'round';
        this.signatureCtx.lineJoin = 'round';
        this.signatureCtx.strokeStyle = '#000000';
        
        this.signaturePaths = [];
        this.signatureCurrentPath = [];
        this.saveSignature();
    }

    undoSignature() {
        if (this.signaturePaths.length > 0) {
            this.signaturePaths.pop();
            this.redrawSignature();
            this.saveSignature();
        }
    }

    redrawSignature() {
        if (!this.signatureCtx) return;

        this.signatureCtx.clearRect(0, 0, this.signatureCanvas.width, this.signatureCanvas.height);

        this.signaturePaths.forEach(path => {
            if (path.length === 0) return;

            this.signatureCtx.beginPath();
            this.signatureCtx.moveTo(path[0].x, path[0].y);

            for (let i = 1; i < path.length; i++) {
                this.signatureCtx.lineTo(path[i].x, path[i].y);
            }

            this.signatureCtx.stroke();
        });
    }

    // ===== FORM SUBMISSION =====
    setupFormSubmission() {
        const serviceForm = document.getElementById('service-form');
        if (serviceForm) {
            serviceForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                // Prevent double submission
                const submitBtn = serviceForm.querySelector('button[type="submit"]');
                if (submitBtn.disabled) return;
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
                
                try {
                    await this.submitServiceForm();
                } catch (error) {
                    console.error('Form submission error:', error);
                } finally {
                    // Re-enable button after 2 seconds
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Complete Service';
                    }, 2000);
                }
            });
        }
    }

    async submitServiceForm() {
        if (!this.currentMachineId) {
            console.error('No machine ID set');
            return;
        }

        const form = document.getElementById('service-form');
        if (!form) return;

        // Validate signature
        const signatureData = document.getElementById('signature-data');
        if (!signatureData || !signatureData.value || this.signaturePaths.length === 0) {
            this.signatureCanvas.style.border = '2px solid #ef4444';
            this.signatureCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            Swal.fire({
                icon: 'error',
                title: 'Signature Required',
                text: 'Please provide your signature before submitting.',
                confirmButtonColor: '#EF4444'
            });
            return;
        }

        // Validate required fields
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (field.id === 'signature-data') return;
            
            if (!field.value || !field.value.trim()) {
                field.classList.add('border-red-500');
                isValid = false;
            } else {
                field.classList.remove('border-red-500');
            }
        });

        if (!isValid) {
            Swal.fire({
                icon: 'error',
                title: 'Missing Required Fields',
                text: 'Please fill in all required fields.',
                confirmButtonColor: '#EF4444'
            });
            return;
        }

        const formData = new FormData(form);
        formData.set('machine_id', this.currentMachineId);

        const isOnline = navigator.onLine;

        if (!isOnline) {
            await this.saveFormOffline(formData);
        } else {
            await this.submitFormOnline();
        }
    }

    async saveFormOffline(formData) {
        try {
            // Process images before saving offline
            const processedImages = await this.processImagesForSubmission();
            
            // Create a structured record object
            const recordData = {
                machine_id: this.currentMachineId,
                service_type: Array.from(formData.getAll('service_type[]')).filter(Boolean),
                identification: formData.get('identification'),
                root_cause: formData.get('root_cause'),
                action_taken: formData.get('action_taken'),
                equipment_status: formData.get('equipment_status'),
                recommendations: formData.get('recommendations') || '',
                approved_by: formData.get('approved_by'),
                service_engineer: formData.get('service_engineer'),
                medtech_signature: formData.get('medtech_signature'),
                service_date: new Date().toISOString(),
                service_engineer_department: formData.get('service_engineer_department'),
                
                // Initialize arrays
                qty: [],
                particulars: [],
                si_dr_no: [],
                before_images: processedImages.before,
                after_images: processedImages.after,
                service_images: processedImages.service,
                calibration_images: processedImages.calibration
            };

            // Process parts data
            const qtyValues = formData.getAll('qty[]');
            const particularsValues = formData.getAll('particulars[]');
            const siDrNoValues = formData.getAll('si_dr_no[]');
            
            if (qtyValues && qtyValues.length > 0) {
                qtyValues.forEach((qty, index) => {
                    // Check if qty is valid and has corresponding particulars
                    if (qty && qty !== '' && particularsValues[index]) {
                        recordData.qty.push(qty);
                        recordData.particulars.push(particularsValues[index] || '');
                        recordData.si_dr_no.push(siDrNoValues[index] || '');
                    }
                });
            }

            console.log('[Offline] Saving record:', {
                machine_id: recordData.machine_id,
                images: {
                    before: recordData.before_images.length,
                    after: recordData.after_images.length,
                    service: recordData.service_images.length,
                    calibration: recordData.calibration_images.length
                },
                parts_count: recordData.qty.length
            });

            if (window.offlineManager) {
                await window.offlineManager.saveServiceRecord(recordData);
                
                // Show success message
                const totalImages = recordData.before_images.length + 
                                   recordData.after_images.length + 
                                   recordData.service_images.length + 
                                   recordData.calibration_images.length;
                
                Swal.fire({
                    icon: 'success',
                    title: 'Saved Offline!',
                    html: `
                        <div class="text-center">
                            <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                            <p class="mb-2">Service report saved offline</p>
                            <p class="text-sm text-gray-600">${totalImages} image(s) included</p>
                            <p class="text-xs text-gray-500 mt-3">
                                <i class="fas fa-sync-alt mr-1"></i>
                                Will sync automatically when you're back online
                            </p>
                        </div>
                    `,
                    showConfirmButton: true,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3B82F6',
                });

                this.closeServiceModal();
            } else {
                throw new Error('Offline manager not available');
            }
        } catch (error) {
            console.error('Offline save error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Save Failed',
                text: error.message || 'Failed to save offline. Please try again.',
                confirmButtonColor: '#EF4444'
            });
        }
    }

    async submitFormOnline() {
        if (!this.currentMachineId) {
            console.error('No machine ID set');
            return;
        }

        const form = document.getElementById('service-form');
        if (!form) return;

        // Validate signature
        const signatureData = document.getElementById('signature-data');
        if (!signatureData || !signatureData.value || this.signaturePaths.length === 0) {
            this.signatureCanvas.style.border = '2px solid #ef4444';
            this.signatureCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            Swal.fire({
                icon: 'error',
                title: 'Signature Required',
                text: 'Please provide your signature before submitting.',
                confirmButtonColor: '#EF4444'
            });
            return;
        }

        // Validate required fields
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (field.id === 'signature-data') return;
            
            if (!field.value || !field.value.trim()) {
                field.classList.add('border-red-500');
                isValid = false;
            } else {
                field.classList.remove('border-red-500');
            }
        });

        if (!isValid) {
            Swal.fire({
                icon: 'error',
                title: 'Missing Required Fields',
                text: 'Please fill in all required fields.',
                confirmButtonColor: '#EF4444'
            });
            return;
        }

        // Show processing modal
        Swal.fire({
            title: 'Processing Service Report',
            html: `
                <div class="text-center">
                    <div class="mb-4">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
                    </div>
                    <p class="text-gray-600">Preparing submission...</p>
                    <div class="mt-4 bg-gray-200 rounded-full h-2.5">
                        <div id="upload-progress" class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                    <p id="upload-status" class="text-sm text-gray-500 mt-2">Initializing...</p>
                </div>
            `,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
        });

        try {
            // STEP 1: Upload images first (one by one to avoid large payload)
            this.updateProgress(10, 'Uploading images...');
            const uploadedImageUrls = await this.uploadAllImagesSeparately();
            
            // STEP 2: Submit form data without images
            this.updateProgress(80, 'Submitting service report...');
            
            const formData = new FormData(form);
            formData.set('machine_id', this.currentMachineId);
            
            // Add uploaded image URLs
            if (Object.keys(uploadedImageUrls).length > 0) {
                formData.append('image_urls', JSON.stringify(uploadedImageUrls));
            }

            // Submit to server
            const response = await fetch(`/service-report/${this.currentMachineId}/complete`, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || `Server error: ${response.status}`);
            }

            this.updateProgress(100, 'Complete!');
            
            await Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: result.message || 'Service report submitted successfully!',
                confirmButtonColor: '#3B82F6',
                timer: 2000
            });

            setTimeout(() => {
                window.location.reload();
            }, 2000);

        } catch (error) {
            console.error('Submission error:', error);
            
            Swal.fire({
                icon: 'error',
                title: 'Submission Failed',
                html: `<p class="text-sm">${error.message}</p>`,
                confirmButtonColor: '#EF4444',
            });
        }
    }

    updateProgress(percent, message) {
        const progressBar = document.getElementById('upload-progress');
        const statusText = document.getElementById('upload-status');
        
        if (progressBar) {
            progressBar.style.width = percent + '%';
            progressBar.textContent = `${percent}%`;
        }
        if (statusText) {
            statusText.textContent = message;
        }
    }

    /**
     * Upload all images separately to avoid large payload
     */
    async uploadAllImagesSeparately() {
        const uploadedUrls = {
            before: [],
            after: [],
            service: [],
            calibration: []
        };

        // Process images first
        const processedImages = await this.processImagesForSubmission();
        
        // Count total images for progress
        const totalImages = Object.values(processedImages)
            .reduce((sum, images) => sum + images.length, 0);
        
        if (totalImages === 0) {
            return uploadedUrls;
        }

        let processedCount = 0;

        // Upload images for each category
        for (const [category, images] of Object.entries(processedImages)) {
            if (images.length === 0) continue;

            for (let i = 0; i < images.length; i++) {
                try {
                    this.updateProgress(
                        10 + Math.round((processedCount / totalImages) * 60),
                        `Uploading ${category} image ${processedCount + 1}/${totalImages}...`
                    );

                    // Upload single image using base64
                    const uploadedUrl = await this.uploadSingleImageBase64(
                        images[i], 
                        category, 
                        this.currentMachineId,
                        i + 1
                    );
                    
                    // Map category names
                    const urlKey = category === 'service' ? 'service' : 
                                   category === 'calibration' ? 'calibration' : category;
                    
                    uploadedUrls[urlKey].push(uploadedUrl);
                    
                    processedCount++;
                    
                    // Small delay to prevent overwhelming server
                    if (i < images.length - 1) {
                        await new Promise(resolve => setTimeout(resolve, 300));
                    }
                    
                } catch (error) {
                    console.error(`Failed to upload ${category} image:`, error);
                    throw new Error(`Failed to upload ${category} images: ${error.message}`);
                }
            }
        }

        return uploadedUrls;
    }

    /**
     * Upload single image using base64 (more reliable than FormData for large images)
     */
    async uploadSingleImageBase64(base64Image, category, machineId, index = 1) {
        try {
            // Get file size in KB
            const sizeKB = Math.round((base64Image.length * 3) / 4 / 1024);
            console.log(`Uploading ${category} image ${index}: ${sizeKB}KB`);

            const response = await fetch('/service-report/upload-base64-image', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    image: base64Image,
                    category: category,
                    machine_id: machineId,
                    filename: `${category}_${machineId}_${Date.now()}_${index}.jpg`
                })
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`Upload failed: ${response.status} - ${errorText.substring(0, 100)}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Upload failed');
            }

            return result.path;
            
        } catch (error) {
            console.error(`Error uploading ${category} image:`, error);
            throw error;
        }
    }

    /**
     * Optimized image compression for upload
     */
    async compressImageForUpload(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();

            reader.onload = (event) => {
                const img = new Image();
                img.onload = () => {
                    try {
                        const canvas = document.createElement('canvas');
                        const ctx = canvas.getContext('2d');
                        
                        if (!ctx) {
                            throw new Error('Failed to get canvas context');
                        }
                        
                        // Calculate new dimensions - limit to 1024px max dimension
                        const maxDimension = 1024;
                        let width = img.width;
                        let height = img.height;
                        
                        if (width > height && width > maxDimension) {
                            height = Math.round((height * maxDimension) / width);
                            width = maxDimension;
                        } else if (height > width && height > maxDimension) {
                            width = Math.round((width * maxDimension) / height);
                            height = maxDimension;
                        }
                        
                        canvas.width = width;
                        canvas.height = height;
                        
                        // Fill with white background (for transparent images)
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, width, height);
                        
                        // Draw image
                        ctx.drawImage(img, 0, 0, width, height);
                        
                        // Compress to JPEG with quality based on file size
                        let quality = 0.7; // Default quality
                        if (file.size < 500 * 1024) { // Less than 500KB
                            quality = 0.85;
                        } else if (file.size > 2 * 1024 * 1024) { // More than 2MB
                            quality = 0.5;
                        }
                        
                        const base64 = canvas.toDataURL('image/jpeg', quality);
                        
                        // Final size check (max 500KB)
                        if (base64.length > 500 * 1024 * 1.5) {
                            // Recompress with lower quality
                            const lowerQuality = canvas.toDataURL('image/jpeg', 0.3);
                            resolve(lowerQuality);
                        } else {
                            resolve(base64);
                        }
                        
                    } catch (error) {
                        reject(new Error(`Compression failed: ${error.message}`));
                    }
                };
                
                img.onerror = () => reject(new Error('Failed to load image'));
                img.src = event.target.result;
            };

            reader.onerror = () => reject(new Error('Failed to read file'));
            reader.readAsDataURL(file);
        });
    }

    // ===== MODAL MANAGEMENT =====
    openServiceModal() {
        const modal = document.getElementById('service-modal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            this.clearForm();
        }
    }

    closeServiceModal() {
        const modal = document.getElementById('service-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
        this.clearForm();
    }

    clearForm() {
        const form = document.getElementById('service-form');
        if (form) {
            form.reset();
        }

        // Clear all image previews and upload data
        Object.keys(this.imageUploads).forEach(category => {
            this.imageUploads[category] = { files: [], previews: [] };
            const previewContainer = document.getElementById(`${category}-image-preview`);
            if (previewContainer) {
                previewContainer.innerHTML = '';
            }
            
            // Update status
            this.updateUploadStatus(category);
        });

        this.clearSignature();
        this.partRowCount = 0;
        
        const partsContainer = document.getElementById('parts-container');
        if (partsContainer) {
            const rows = partsContainer.querySelectorAll('.part-row');
            rows.forEach(row => row.remove());
        }
        
        // Clear others checkbox
        const othersCheckbox = document.getElementById('others-checkbox');
        if (othersCheckbox) {
            othersCheckbox.checked = false;
        }
        const othersInput = document.getElementById('others-input');
        if (othersInput) {
            othersInput.classList.add('hidden');
            const input = othersInput.querySelector('input');
            if (input) input.value = '';
        }
    }
}

// ============================================
// GLOBAL INITIALIZATION & FUNCTIONS
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    window.serviceManager = new ServiceManager();
});

function closeServiceModal() {
    if (window.serviceManager) {
        window.serviceManager.closeServiceModal();
    }
}

document.addEventListener('click', function(e) {
    const modal = document.getElementById('service-modal');
    if (modal && e.target === modal) {
        closeServiceModal();
    }
});
</script>
<!-- Location Dropdown Script - NO AUTO-SUBMIT while typing -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const locationTrigger = document.getElementById('location-trigger');
    const locationDropdown = document.getElementById('location-dropdown');
    const locationSearchInput = document.getElementById('location-search-input');
    const locationFilter = document.getElementById('location-filter');
    const locationDisplay = document.getElementById('location-display');
    const locationOptions = document.querySelectorAll('.location-option');
    const filterForm = document.getElementById('service-filter-form');

    if (!locationTrigger) return;

    // Toggle dropdown on trigger click
    locationTrigger.addEventListener('click', (e) => {
        e.preventDefault();
        locationDropdown.classList.toggle('hidden');
        if (!locationDropdown.classList.contains('hidden')) {
            locationSearchInput.focus();
        }
    });

    // Search functionality - Filter options in real-time (NO form submission)
    locationSearchInput.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        let visibleCount = 0;
        
        locationOptions.forEach(option => {
            const text = option.textContent.toLowerCase();
            const isVisible = text.includes(searchTerm);
            option.classList.toggle('hidden', !isVisible);
            if (isVisible) visibleCount++;
        });
        
        // Show "No results" message if needed
        if (visibleCount === 0) {
            let noResultsMsg = document.getElementById('location-no-results');
            if (!noResultsMsg) {
                noResultsMsg = document.createElement('div');
                noResultsMsg.id = 'location-no-results';
                noResultsMsg.className = 'px-4 py-3 text-center text-gray-500 text-sm';
                document.getElementById('location-options-container').appendChild(noResultsMsg);
            }
            noResultsMsg.textContent = 'No locations found';
        } else {
            const noResultsMsg = document.getElementById('location-no-results');
            if (noResultsMsg) noResultsMsg.remove();
        }
    });

    // Handle option selection - AJAX Submit (NO Page Refresh)
    locationOptions.forEach(option => {
        option.addEventListener('click', (e) => {
            e.preventDefault();
            const value = option.getAttribute('data-value');
            const text = option.textContent.trim();
            
            locationFilter.value = value;
            locationDisplay.textContent = text || 'Select Location';
            locationSearchInput.value = '';
            locationDropdown.classList.add('hidden');
            
            // Submit form via AJAX (NO page refresh)
            submitFilterFormAjax(filterForm);
        });
    });

    // Hide dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.relative') && !e.target.closest('#location-trigger')) {
            locationDropdown.classList.add('hidden');
        }
    });

    // Display current selection on page load
    const selectedValue = locationFilter.value;
    if (selectedValue) {
        const selectedOption = locationFilter.querySelector(`option[value="${selectedValue}"]`);
        if (selectedOption) {
            locationDisplay.textContent = selectedOption.textContent.trim();
        }
    }
});

// AJAX Form Submission (NO page refresh)
function submitFilterFormAjax(form) {
    const url = form.getAttribute('action');
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    // Show loading state
    const loadingOverlay = document.createElement('div');
    loadingOverlay.className = 'fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50';
    loadingOverlay.innerHTML = `
        <div class="bg-white rounded-lg p-6 flex flex-col items-center shadow-lg">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mb-4"></div>
            <p class="text-gray-600 text-sm">Fetching machines...</p>
        </div>
    `;
    document.body.appendChild(loadingOverlay);

    fetch(`${url}?${params.toString()}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html'
        }
    })
    .then(response => {
        if (!response.ok) throw new Error('Network response error');
        return response.text();
    })
    .then(html => {
        // Parse the returned HTML
        const parser = new DOMParser();
        const newDoc = parser.parseFromString(html, 'text/html');
        
        // Get the grid/table container that has the machines
        const cardView = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2.lg\\:grid-cols-3.xl\\:grid-cols-4');
        const tableView = document.querySelector('.bg-white.shadow.rounded-lg.overflow-hidden');
        
        const newCardView = newDoc.querySelector('.grid.grid-cols-1.md\\:grid-cols-2.lg\\:grid-cols-3.xl\\:grid-cols-4');
        const newTableView = newDoc.querySelector('.bg-white.shadow.rounded-lg.overflow-hidden');
        
        // Replace card view if it exists
        if (newCardView && cardView) {
            cardView.replaceWith(newCardView);
        }
        
        // Replace table view if it exists
        if (newTableView && tableView) {
            tableView.replaceWith(newTableView);
        }
        
        // Update pagination area
        const paginationOld = document.querySelector('.bg-white.px-4.py-3.flex.items-center.justify-between.border-t.border-gray-200');
        const paginationNew = newDoc.querySelector('.bg-white.px-4.py-3.flex.items-center.justify-between.border-t.border-gray-200');
        
        if (paginationNew && paginationOld) {
            paginationOld.replaceWith(paginationNew);
        } else if (paginationNew) {
            // Insert pagination if it doesn't exist
            const container = cardView || tableView;
            if (container) {
                container.parentElement.insertAdjacentElement('afterend', paginationNew);
            }
        }
        
        // Update active filter badges
        const filterBadgesOld = document.querySelector('[class*="mt-4 pt-4 border-t"][class*="border-gray-200"]');
        const filterBadgesNew = newDoc.querySelector('[class*="mt-4 pt-4 border-t"][class*="border-gray-200"]');
        
        if (filterBadgesNew && filterBadgesOld) {
            filterBadgesOld.replaceWith(filterBadgesNew);
        } else if (filterBadgesNew && !filterBadgesOld) {
            // Insert filter badges if they don't exist
            const filterForm = document.getElementById('service-filter-form');
            if (filterForm) {
                filterForm.parentElement.insertAdjacentElement('afterend', filterBadgesNew);
            }
        }
        
        // Re-initialize service manager if it exists
        if (window.serviceManager) {
            window.serviceManager.setupModalTriggers();
        }
        
        // Scroll to results
        setTimeout(() => {
            const resultsSection = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2, .bg-white.shadow.rounded-lg.overflow-hidden');
            if (resultsSection) {
                resultsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 100);
        
        // Remove loading overlay
        loadingOverlay.remove();
    })
    .catch(error => {
        console.error('AJAX error:', error);
        loadingOverlay.remove();
        
        // Fallback to regular form submission
        console.log('Falling back to regular form submission...');
        form.submit();
    });
}
</script>

@endsection