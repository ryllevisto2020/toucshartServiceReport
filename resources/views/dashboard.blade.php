@extends('layouts.app')
@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Welcome Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
        <p class="text-gray-600 mt-2">Welcome to your dashboard! Here's an overview of your system.</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-500 mr-4">
                    <i class="fa-solid fa-cogs text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Machines</p>
                    <h3 class="text-2xl font-bold text-gray-800">24</h3>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-500 mr-4">
                    <i class="fa-solid fa-clipboard-check text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Active Services</p>
                    <h3 class="text-2xl font-bold text-gray-800">12</h3>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-yellow-500">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-500 mr-4">
                    <i class="fa-solid fa-triangle-exclamation text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending Issues</p>
                    <h3 class="text-2xl font-bold text-gray-800">5</h3>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-red-500">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-500 mr-4">
                    <i class="fa-solid fa-boxes-stacked text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-600">Low Stock Items</p>
                    <h3 class="text-2xl font-bold text-gray-800">3</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Machine Status Chart -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">Machine Status Overview</h2>
                <div class="text-sm text-gray-500">
                    <i class="fa-solid fa-filter mr-1"></i>
                    <span>Last 30 days</span>
                </div>
            </div>
            <div class="h-80">
                <canvas id="machineStatusChart"></canvas>
            </div>
        </div>
        
        <!-- Service Requests Trend -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">Service Requests Trend</h2>
                <div class="text-sm text-gray-500">
                    <i class="fa-solid fa-filter mr-1"></i>
                    <span>Last 6 months</span>
                </div>
            </div>
            <div class="h-80">
                <canvas id="serviceRequestsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Activity & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Activity -->
        <div class="bg-white rounded-lg shadow p-6 lg:col-span-2">
            <h2 class="text-xl font-bold text-gray-800 mb-6">Recent Activity</h2>
            <div class="space-y-4">
                <div class="flex items-start border-b border-gray-100 pb-4">
                    <div class="p-2 rounded-full bg-blue-100 text-blue-500 mr-4">
                        <i class="fa-solid fa-wrench"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Preventive maintenance completed</p>
                        <p class="text-sm text-gray-600">Machine #MCH-2456 was serviced successfully</p>
                        <p class="text-xs text-gray-500 mt-1">2 hours ago</p>
                    </div>
                </div>
                
                <div class="flex items-start border-b border-gray-100 pb-4">
                    <div class="p-2 rounded-full bg-yellow-100 text-yellow-500 mr-4">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">New issue reported</p>
                        <p class="text-sm text-gray-600">Machine #MCH-1289 has a calibration problem</p>
                        <p class="text-xs text-gray-500 mt-1">5 hours ago</p>
                    </div>
                </div>
                
                <div class="flex items-start border-b border-gray-100 pb-4">
                    <div class="p-2 rounded-full bg-green-100 text-green-500 mr-4">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Service report submitted</p>
                        <p class="text-sm text-gray-600">Quarterly maintenance for Machine #MCH-3378</p>
                        <p class="text-xs text-gray-500 mt-1">Yesterday</p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <div class="p-2 rounded-full bg-red-100 text-red-500 mr-4">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Low inventory alert</p>
                        <p class="text-sm text-gray-600">Filter cartridges running low (only 5 remaining)</p>
                        <p class="text-xs text-gray-500 mt-1">2 days ago</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-8
            
            
            
            
            
            00 mb-6">Quick Actions</h2>
            <div class="space-y-4">
                <a href="{{route('machines.index')}}" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                    <div class="p-2 rounded-full bg-blue-500 text-white mr-4">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Register New Machine</p>
                        <p class="text-sm text-gray-600">Add a new machine to the system</p>
                    </div>
                </a>
                
                <a href="{{ route('issues.index') }}" class="flex items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition-colors">
                    <div class="p-2 rounded-full bg-yellow-500 text-white mr-4">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Report an Issue</p>
                        <p class="text-sm text-gray-600">Log a new machine problem</p>
                    </div>
                </a>
                
                <a href="{{route('service.report')}}" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                    <div class="p-2 rounded-full bg-green-500 text-white mr-4">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Create Service Report</p>
                        <p class="text-sm text-gray-600">Document completed maintenance</p>
                    </div>
                </a>
                
                <a href="" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                    <div class="p-2 rounded-full bg-purple-500 text-white mr-4">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Check Inventory</p>
                        <p class="text-sm text-gray-600">View spare parts stock levels</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Machine Status Chart
        const machineStatusCtx = document.getElementById('machineStatusChart').getContext('2d');
        const machineStatusChart = new Chart(machineStatusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Operational', 'Maintenance', 'Out of Service', 'Idle'],
                datasets: [{
                    data: [65, 15, 10, 10],
                    backgroundColor: [
                        '#10B981', // Green
                        '#F59E0B', // Yellow
                        '#EF4444', // Red
                        '#6B7280'  // Gray
                    ],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.label}: ${context.raw}%`;
                            }
                        }
                    }
                }
            }
        });

        // Service Requests Trend Chart
        const serviceRequestsCtx = document.getElementById('serviceRequestsChart').getContext('2d');
        const serviceRequestsChart = new Chart(serviceRequestsCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Preventive Maintenance',
                    data: [12, 19, 14, 16, 18, 15],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.3,
                    fill: true
                }, {
                    label: 'Corrective Maintenance',
                    data: [5, 8, 6, 9, 7, 10],
                    borderColor: '#EF4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    labels: {
                        padding: 20,
                    }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Requests'
                        }
                    }
                }
            }
        });
    });
</script>
@endsection

