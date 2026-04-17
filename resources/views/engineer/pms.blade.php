@extends('layouts.app')

@section('content')
<main class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Section -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Service Reports</h1>
                <p class="text-gray-600 mt-1">Complete service history and maintenance records</p>
            </div>
            <div class="flex space-x-3">
                <button onclick="exportReports()" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-download mr-2"></i>
                    Export Reports
                </button>
                <button onclick="printReports()" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-print mr-2"></i>
                    Print Reports
                </button>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-clipboard-list text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">Total Services</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $totalServices }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-calendar-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">This Month</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $monthlyServices }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-user-cog text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">Active Engineers</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $activeEngineers }}</p>
                </div>
            </div>
        </div>
        
    </div>

    <!-- Advanced Filters -->
    <div class="bg-white rounded-lg shadow mb-8">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Filter Service Reports</h3>
        </div>
        <form method="GET" action="" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Client Name Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Client Name</label>
                    <select name="client_name" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Clients</option>
                        @foreach($clients as $client)
                            <option value="{{ $client }}" {{ request('client_name') == $client ? 'selected' : '' }}>
                                {{ $client }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Serial Number Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Serial Number</label>
                    <input type="text" name="serial_number" value="{{ request('serial_number') }}" 
                           placeholder="Enter serial number" 
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <!-- Location Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Client Location</label>
                    <select name="client_location" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Locations</option>
                        @foreach($locations as $location)
                            <option value="{{ $location }}" {{ request('client_location') == $location ? 'selected' : '' }}>
                                {{ $location }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Service Type Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Type</label>
                    <select name="service_type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="PMS" {{ request('service_type') == 'PMS' ? 'selected' : '' }}>PMS</option>
                        <option value="Troubleshooting" {{ request('service_type') == 'Troubleshooting' ? 'selected' : '' }}>Troubleshooting</option>
                        <option value="Installation" {{ request('service_type') == 'Installation' ? 'selected' : '' }}>Installation</option>
                        <option value="Warranty" {{ request('service_type') == 'Warranty' ? 'selected' : '' }}>Warranty</option>
                    </select>
                </div>

                <!-- Date Range -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" 
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" 
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <!-- Engineer Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Service Engineer</label>
                    <select name="service_engineer" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Engineers</option>
                        @foreach($engineers as $engineer)
                            <option value="{{ $engineer }}" {{ request('service_engineer') == $engineer ? 'selected' : '' }}>
                                {{ $engineer }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Equipment Status</label>
                    <select name="equipment_status" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="Operational" {{ request('equipment_status') == 'Operational' ? 'selected' : '' }}>Operational</option>
                        <option value="Not Operational" {{ request('equipment_status') == 'Not Operational' ? 'selected' : '' }}>Not Operational</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block pt-5 text-sm font-medium text-gray-700 mb-2">Search Problem</label>
                <input type="text" name="problem" value="{{ request('problem') }}"
                    placeholder="Search issues, root cause, actions..."
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div class="flex justify-between items-center mt-6 pt-4 border-t border-gray-200">
                <div class="text-sm text-gray-500">
                    Showing {{ $serviceRecords->count() }} of {{ $serviceRecords->total() }} results
                </div>
                <div class="flex space-x-3">
                  <a href="{{ route('machine.report') }}" 
                    class="inline-flex items-center px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-`ium rounded-lg transition-colors">
                        <i class="fas fa-undo mr-2"></i>
                        Reset Filters
                    </a>
                    <button type="submit" class="inline-flex items-center px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                        <i class="fas fa-filter mr-2"></i>
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Service Records Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Service Records</h3>
        </div>

        @if($serviceRecords->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Machine Details
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Service Info
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Service Details
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Personnel
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($serviceRecords as $record)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <!-- Machine Details -->
                                <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-12 w-12">
                                        <img class="h-12 w-12 rounded-lg object-cover border" 
                                             src="{{ $record->machine && $record->machine->image_path ? Storage::url($record->machine->image_path) : asset('machines/default-machine.jpg') }}" 
                                             alt="{{ $record->machine->name ?? 'Deleted Machine' }}">
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-semibold text-gray-900">{{ $record->machine->name ?? 'Machine Deleted' }}</div>
                                        <div class="text-xs text-gray-500">{{ $record->machine->model ?? 'N/A' }}</div>
                                        <div class="text-xs font-medium text-blue-600">SN: {{ $record->machine->serial_number ?? 'N/A' }}</div>
                                        <div class="text-xs text-gray-500">{{ $record->machine->client_location ?? 'N/A' }}</div>
                                    </div>
                                </div>
                            </td>

                                <!-- Service Info -->
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $record->formatted_service_date }}
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        {{ $record->service_type_display }}
                                    </div>
                                    @if($record->service_images && count($record->service_images) > 0)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800">
                                                <i class="fas fa-camera mr-1"></i>
                                                {{ count($record->service_images) }} images
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                <!-- Service Details -->
                                <td class="px-6 py-4">
                                    <div class="max-w-xs">
                                        <div class="text-xs text-gray-600 mb-1">
                                            <strong>Issue:</strong> {{ Str::limit($record->root_cause_findings, 60) }}
                                        </div>
                                        <div class="text-xs text-gray-600 mb-1">
                                            <strong>Action:</strong> {{ Str::limit($record->action_taken, 60) }}
                                        </div>
                                        @if($record->parts_replaced && count($record->parts_replaced) > 0)
                                            <div class="text-xs text-gray-600">
                                                <strong>Parts:</strong> {{ count($record->parts_replaced) }} replaced
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <!-- Personnel -->
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900">{{ $record->service_engineer }}</div>
                                    <div class="text-xs text-gray-500">Engineer</div>
                                    <div class="text-xs text-gray-600 mt-1">{{ $record->approved_by }}</div>
                                    <div class="text-xs text-gray-500">Approved by</div>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        {{ $record->equipment_status == 'Operational' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $record->equipment_status }}
                                    </span>
                                    <div class="text-xs text-gray-500 mt-1">
                                        ID: #{{ str_pad($record->id, 4, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-4 text-right">
                                    <div class="flex space-x-2">
                                        <button onclick="viewServiceDetails({{ $record->id }})" 
                                                class="text-blue-600 hover:text-blue-900 text-sm"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <button onclick="editServiceReport({{ $record->id }})"
                                                class="text-yellow-600 hover:text-yellow-900 text-sm"
                                                title="Edit Report">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteServiceReport({{ $record->id }})"
                                                class="text-red-600 hover:text-red-900 text-sm"
                                                title="Delete Report">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                          
                                        <button onclick="printServiceReport({{ $record->id }})" 
                                                class="text-green-600 hover:text-green-900 text-sm"
                                                title="Print Report">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-6 py-3 border-t border-gray-200">
                {{ $serviceRecords->appends(request()->query())->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <div class="text-gray-400 text-6xl mb-4">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Service Records Found</h3>
                <p class="text-gray-500">No service records match your current filter criteria.</p>
            </div>
        @endif
    </div>
</main>

<!-- Service Details Modal -->
<div id="service-details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Service Report Details</h3>
            <button onclick="closeServiceDetailsModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="service-details-content" class="max-h-[70vh] overflow-y-auto">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Add the required CDN for jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/email.js') }}"></script>


<style>
@media print {
    .no-print {
        display: none !important;
    }
    
    .print-only {
        display: block !important;
    }
    
    body {
        -webkit-print-color-adjust: exact;
    }
}

/* Custom scrollbar for table */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>

<script>
// Service Details Modal Functions
function viewServiceDetails(recordId) {
    // Show loading state
    const modalContent = document.getElementById('service-details-content');
    modalContent.innerHTML = `
        <div class="flex justify-center items-center py-8">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
            <span class="ml-3 text-gray-600">Loading details...</span>
        </div>
    `;
    
    document.getElementById('service-details-modal').classList.remove('hidden');

    fetch(`/service-report/${recordId}/details`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw new Error(err.message || 'Network response was not ok'); });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            document.getElementById('service-details-content').innerHTML = data.html;
        } else {
            throw new Error(data.message || 'Failed to load service details');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('service-details-content').innerHTML = `
            <div class="text-center py-8">
                <div class="text-red-500 text-4xl mb-4">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Error Loading Details</h3>
                <p class="text-gray-600 mb-4">${error.message}</p>
                <button onclick="viewServiceDetails(${recordId})" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Try Again
                </button>
            </div>
        `;
    });
}

function closeServiceDetailsModal() {
    document.getElementById('service-details-modal').classList.add('hidden');
}

// Print Functions - FIXED
function printServiceReport(recordId) {
    Swal.fire({
        title: 'Generating Report',
        text: 'Please wait while we prepare the print view...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch(`/service-report/${recordId}/print`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw new Error(err.message || 'Network response was not ok'); });
        }
        return response.json();
    })
    .then(data => {
        Swal.close();
        if (data.success) {
            // Open print window with generated HTML
            const printWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes');
            printWindow.document.write(data.print_html);
            printWindow.document.close();
            
            // Auto-print after content loads
            printWindow.onload = function() {
                printWindow.print();
            };
        } else {
            throw new Error(data.message || 'Failed to generate print view');
        }
    })
    .catch(error => {
        Swal.close();
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Print Error',
            text: error.message || 'Something went wrong while printing'
        });
    });
}
function printReports() {
    const params = new URLSearchParams(window.location.search);
    
    Swal.fire({
        title: 'Generating Reports',
        text: 'Please wait while we prepare all reports...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch(`/service-report/print?${params.toString()}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw new Error(err.message || 'Network response was not ok'); });
        }
        return response.json();
    })
    .then(data => {
        Swal.close();
        if (data.success) {
            const printWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes');
            printWindow.document.write(data.print_html);
            printWindow.document.close();
            
            printWindow.onload = function() {
                printWindow.print();
            };
        } else {
            throw new Error(data.message || 'Failed to generate print view');
        }
    })
    .catch(error => {
        Swal.close();
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Print Error',
            text: error.message || 'Something went wrong while printing'
        });
    });
}
// Update Function
function updateServiceReport(recordId) {
    const form = document.getElementById('service-form');
    const formData = new FormData(form);
    
    fetch(`/service-report/${recordId}/update`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: data.message || 'Service record updated successfully!'
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to update service record'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Something went wrong'
        });
    });
}

function exportReports() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = `/service-report/export?${params.toString()}`;
}

// Edit Function

function editServiceReport(recordId) {
    fetch(`/service-report/${recordId}/edit`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Failed to load service record');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            document.getElementById('service-details-content').innerHTML = data.edit_html;
            document.getElementById('service-details-modal').classList.remove('hidden');

            // Initialize event listeners for the edit form
            const editForm = document.getElementById('edit-service-form');
            editForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                // Add CSRF token to formData
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
                
                updateServiceReport(recordId, formData);
            });

            // Initialize event listeners for remove part buttons
            document.querySelectorAll('.remove-part').forEach(button => {
                button.addEventListener('click', function() {
                    this.closest('.flex').remove();
                });
            });
        } else {
            throw new Error(data.message || 'Failed to load service record');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message || 'Failed to load service record'
        });
    });
}

// Add part row for edit form
function addPartRowToEdit() {
    const container = document.getElementById('edit-parts-container');
    const row = document.createElement('div');
    row.className = 'flex gap-2 items-center mb-2';
    row.innerHTML = `
        <input name="qty[]" type="number" min="1" placeholder="Qty" class="w-20 rounded border px-2 py-1">
        <input name="particulars[]" type="text" placeholder="Part name/number" class="flex-1 rounded border px-2 py-1">
        <input name="si_dr_no[]" type="text" placeholder="SI/DR#" class="w-32 rounded border px-2 py-1">
        <button type="button" class="text-red-500 remove-part">&times;</button>
    `;
    container.appendChild(row);
    row.querySelector('.remove-part').addEventListener('click', () => row.remove());
}

// Close edit modal
function closeEditModal() {
    document.getElementById('service-details-modal').classList.add('hidden');
}

// Update service report with form data
function updateServiceReport(recordId, formData) {
    // Show loading state
    Swal.fire({
        title: 'Updating...',
        text: 'Please wait while we update the service record',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch(`/service-report/${recordId}/update`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Update failed');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: data.message || 'Service record updated successfully!'
            }).then(() => {
                window.location.reload();
            });
        } else {
            throw new Error(data.message || 'Update failed');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message || 'Failed to update service record'
        });
    });
}

// Delete Function
function deleteServiceReport(recordId) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will permanently delete this service record!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Deleting...',
                text: 'Please wait while we delete the record',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch(`/service-report/${recordId}/delete`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw new Error(err.message || 'Delete failed'); });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: data.message || 'Service record has been deleted.',
                        confirmButtonColor: '#3085d6',
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Failed to delete service record');
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Delete Failed',
                    text: error.message || 'Something went wrong while deleting the record'
                });
            });
        }
    });
}

// Close modal when clicking outside
document.getElementById('service-details-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeServiceDetailsModal();
    }
});

// Auto-submit form on select change (optional)
document.querySelectorAll('select[name]').forEach(select => {
    select.addEventListener('change', function() {
        // Uncomment to auto-submit on change
        // this.form.submit();
    });
});

// Add part row function
function addPartRow(partData = null) {
    const partsContainer = document.getElementById('parts-container');
    const row = document.createElement('div');
    row.className = 'flex gap-2 items-center';
    row.innerHTML = `
        <input name="qty[]" type="number" min="1" placeholder="Qty" value="${partData ? partData.qty : ''}" class="w-20 rounded border px-2 py-1">
        <input name="particulars[]" type="text" placeholder="Part name/number" value="${partData ? partData.particulars : ''}" class="flex-1 rounded border px-2 py-1">
        <input name="si_dr_no[]" type="text" placeholder="SI/DR#" value="${partData ? partData.si_dr_no : ''}" class="w-32 rounded border px-2 py-1">
        <button type="button" class="text-red-500 remove-part">&times;</button>`;
    partsContainer.appendChild(row);
    row.querySelector('.remove-part').addEventListener('click', () => row.remove());
}

// Add image preview function
function addImagePreview(imageSrc) {
    const imagePreview = document.getElementById('image-preview');
    const div = document.createElement('div');
    div.className = 'relative group';
    div.innerHTML = `
        <img src="${imageSrc}" class="w-24 h-24 object-cover rounded"/>
        <button type="button" class="absolute top-0 right-0 p-1 bg-red-500 text-white rounded-full opacity-0 group-hover:opacity-100 remove-image">&times;</button>`;
    imagePreview.appendChild(div);
    div.querySelector('.remove-image').addEventListener('click', () => {
        div.remove();
    });
}

// Make functions available globally
window.addPartRow = addPartRow;
window.addImagePreview = addImagePreview;
</script>
@endsection