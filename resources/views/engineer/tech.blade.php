@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header Section with Add Client Button -->
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Engineer Assignments</h1>
                <p class="mt-2 text-sm text-gray-600">Manage technical engineers and their client assignments</p>
            </div>
            <button onclick="document.getElementById('addClientModal').classList.remove('hidden')" 
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add New Client
            </button>
        </div>

        <!-- Search and Filter Section -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative col-span-2">
                    <input type="text" placeholder="Search engineers or clients..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 pl-10">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Filter by specialization</option>
                        <option value="biomedical">Biomedical</option>
                        <option value="mechanical">Mechanical</option>
                        <option value="electrical">Electrical</option>
                    </select>
                </div>
                <div>
                    <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Filter by availability</option>
                        <option value="available">Available</option>
                        <option value="assigned">Assigned</option>
                        <option value="on-leave">On Leave</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Engineers Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Engineer Card -->
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-shadow duration-300">
                <div class="p-6">
                    <div class="flex items-center space-x-4">
                        <img src="https://ui-avatars.com/api/?name=John+Doe&background=0D8ABC&color=fff" 
                             alt="Engineer avatar" 
                             class="w-16 h-16 rounded-full border-2 border-blue-100">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">John Doe</h3>
                            <p class="text-sm text-gray-500">Biomedical Engineer</p>
                            <div class="flex items-center mt-2 space-x-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Available
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    5 Years Experience
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Current Assignment Info -->
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <h4 class="text-sm font-medium text-gray-900">Current Assignments</h4>
                        <div class="mt-2 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Manila Doctors Hospital</span>
                                <span class="text-blue-600">Primary</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">St. Luke's Medical Center</span>
                                <span class="text-gray-600">Secondary</span>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-4 flex space-x-3">
                        <button class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            View Details
                        </button>
                        <button class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                            Edit Assignments
                        </button>
                    </div>
                </div>
            </div>

            <!-- More Engineer Cards (Similar Structure) -->
            <!-- You can duplicate the above card structure for more engineers -->
        </div>
    </div>
</div>

<!-- Add Client Modal -->
<div id="addClientModal" class="hidden fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full mx-auto">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h2 class="text-xl font-semibold text-gray-900">Add New Client</h2>
            <button onclick="document.getElementById('addClientModal').classList.add('hidden')" 
                    class="text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-6">
            <form class="space-y-6">
                <!-- Client Information -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Client Name</label>
                        <input type="text" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Contact Person</label>
                            <input type="text" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Contact Number</label>
                            <input type="tel" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Address</label>
                        <textarea rows="2" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                </div>

                <!-- Engineer Assignment Section -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-900">Assign Engineers</h3>
                    
                    <div class="border border-gray-200 rounded-lg p-4 space-y-4">
                        <div class="flex items-center space-x-4">
                            <select class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Primary Engineer</option>
                                <option value="1">John Doe - Biomedical</option>
                                <option value="2">Jane Smith - Mechanical</option>
                            </select>
                            <select class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Backup Engineer</option>
                                <option value="1">John Doe - Biomedical</option>
                                <option value="2">Jane Smith - Mechanical</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Additional Notes</label>
                        <textarea rows="2" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                </div>
            </form>
        </div>

        <div class="px-6 py-4 bg-gray-50 rounded-b-xl flex justify-end space-x-3">
            <button onclick="document.getElementById('addClientModal').classList.add('hidden')" 
                    class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                Cancel
            </button>
            <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                Add Client
            </button>
        </div>
    </div>
</div>
@endsection
