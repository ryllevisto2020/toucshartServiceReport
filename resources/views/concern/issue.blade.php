@extends('layouts.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
    body { 
        font-family: 'Inter', sans-serif; 
        background-color: #f8fafc;
    }
    .gradient-bg { 
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
    }
    .card-hover { 
        transition: all 0.3s ease; 
    }
    .card-hover:hover { 
        transform: translateY(-2px); 
        box-shadow: 0 12px 24px rgba(0,0,0,0.1); 
    }
    .status-pending { 
        background-color: #fef3c7;
        color: #d97706;
    }
    .status-ongoing {
        background-color: #dbeafe;
        color: #1e40af;
    }
    .status-resolved {
        background-color: #d1fae5;
        color: #065f46;
    }
    .status-critical {
        background-color: #fee2e2;
        color: #dc2626;
        animation: pulse-critical 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    @keyframes pulse-critical {
        0%, 100% { 
            opacity: 1;
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4);
        }
        50% { 
            opacity: .85;
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }
    }
    .critical-row {
        background-color: #fef2f2 !important;
        border-left: 4px solid #dc2626;
    }
    .critical-row:hover {
        background-color: #fee2e2 !important;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
        animation: fadeIn 0.3s ease;
    }
    .modal.show {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .modal-content {
        background-color: #ffffff;
        border-radius: 16px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        animation: slideUp 0.3s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    /* File Upload Styles */
    .file-upload-area {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 2rem;
        text-align: center;
        transition: all 0.3s;
        cursor: pointer;
    }
    .file-upload-area:hover {
        border-color: #667eea;
        background-color: #f8fafc;
    }
    .file-upload-area.drag-over {
        border-color: #667eea;
        background-color: #eef2ff;
    }
    .file-preview {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-top: 0.5rem;
    }
    .file-preview-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: white;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
    }
    .attachment-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    .attachment-item {
        position: relative;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.3s;
    }
    .attachment-item:hover {
        border-color: #667eea;
        transform: translateY(-2px);
    }
    .attachment-image {
        width: 100%;
        height: 120px;
        object-fit: cover;
    }
    .attachment-file {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 120px;
        background: #f8fafc;
    }
    .form-input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.875rem;
        transition: all 0.2s;
    }
    .form-input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    .form-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
    }
    .required::after {
        content: '*';
        color: #dc2626;
        margin-left: 0.25rem;
    }
    .info-row {
        display: flex;
        padding: 0.75rem 0;
        border-bottom: 1px solid #f3f4f6;
    }
    .info-row:last-child {
        border-bottom: none;
    }
    .info-label {
        font-weight: 600;
        color: #6b7280;
        min-width: 180px;
    }
    .info-value {
        color: #111827;
        flex: 1;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container mx-auto px-4 py-8 max-w-full">
    <!-- Modern Header -->
    <header class="mb-8">
        <div class="gradient-bg rounded-xl shadow-xl p-8 text-white">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-3">
                            <i class="fas fa-file-alt text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold">Client Concern Monitoring</h1>
                            <p class="text-white text-opacity-90 mt-1">Comprehensive issue tracking with multimedia support</p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col items-end">
                    <div class="bg-blue-300 bg-opacity-10 backdrop-blur-md rounded-xl p-4 border border-white border-opacity-20">
                        <p class="text-sm font-semibold" id="currentDate"></p>
                    </div>
                    <div class="mt-2 text-white text-opacity-80">
                        <span id="reportPeriod">Today's Report • Updated: <span id="lastUpdated"></span></span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Auto-Escalation Alert -->
    @if($stats['critical'] > 0)
    <div class="mb-6 bg-gradient-to-r from-amber-100 to-orange-100 border-l-4 border-amber-600 rounded-xl p-4 flex items-start gap-4 animate-slide-in">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-triangle text-2xl text-amber-600"></i>
        </div>
        <div class="flex-1">
            <h3 class="text-lg font-bold text-gray-900 mb-1">Critical Issues Detected</h3>
            <p class="text-sm text-gray-700">
                {{ $stats['critical'] }} {{ $stats['critical'] === 1 ? 'issue has' : 'issues have' }} been pending for more than 3 hours and require immediate attention.
            </p>
        </div>
    </div>
    @endif

    <!-- Filter & Actions Bar -->
    <div class="mb-6 flex flex-wrap gap-3 items-center justify-between">
        <div class="flex gap-2 flex-wrap">
            <button onclick="filterIssues('pending')" id="filterPending" class="px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-amber-500 text-amber-600">
                <i class="fas fa-clock mr-2"></i>Pending
            </button>
            <button onclick="filterIssues('ongoing')" id="filterOngoing" class="px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-gray-200 text-gray-700 hover:border-blue-500 hover:text-blue-600">
                <i class="fas fa-tasks mr-2"></i>Ongoing
                @if($stats['ongoing'] > 0)
                <span class="ml-1 px-2 py-0.5 bg-blue-500 text-white rounded-full text-xs">{{ $stats['ongoing'] }}</span>
                @endif
            </button>
            <button onclick="filterIssues('critical')" id="filterCritical" class="px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-gray-200 text-gray-700 hover:border-red-500 hover:text-red-600">
                <i class="fas fa-exclamation-circle mr-2"></i>Critical
                @if($stats['critical'] > 0)
                <span class="ml-1 px-2 py-0.5 bg-red-500 text-white rounded-full text-xs">{{ $stats['critical'] }}</span>
                @endif
            </button>
            <button onclick="filterIssues('resolved')" id="filterResolved" class="px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-gray-200 text-gray-700 hover:border-green-500 hover:text-green-600">
                <i class="fas fa-check-circle mr-2"></i>Resolved
            </button>
            <button onclick="filterIssues('all')" id="filterAll" class="px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-gray-200 text-gray-700 hover:border-indigo-600 hover:text-indigo-600">
                <i class="fas fa-list mr-2"></i>All Issues
            </button>
        </div>
        <div class="flex gap-2">
            <button onclick="openIssueModal()" class="px-4 py-2.5 rounded-lg font-medium bg-indigo-600 shadow-sm hover:shadow-md transition text-white hover:bg-indigo-700">
                <i class="fas fa-plus mr-2"></i>New Issue
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <section class="mb-8 grid grid-cols-1 md:grid-cols-5 gap-6">
        <div class="bg-white rounded-2xl shadow-lg p-6 card-hover border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 uppercase tracking-wide">Total Issues</p>
                    <p class="text-4xl font-bold text-gray-900 mt-2">{{ $stats['total'] ?? 0 }}</p>
                </div>
                <div class="bg-indigo-100 rounded-full p-4">
                    <i class="fas fa-tasks text-2xl text-indigo-600"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-gray-600">
                <i class="fas fa-chart-line text-indigo-500 mr-1"></i>
                <span>All reported issues</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 card-hover border-l-4 border-amber-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 uppercase tracking-wide">Pending</p>
                    <p class="text-4xl font-bold text-amber-600 mt-2">{{ $stats['pending'] ?? 0 }}</p>
                </div>
                <div class="bg-amber-100 rounded-full p-4">
                    <i class="fas fa-hourglass-half text-2xl text-amber-600"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-gray-600">
                <span>Awaiting action</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 card-hover border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 uppercase tracking-wide">Ongoing</p>
                    <p class="text-4xl font-bold text-blue-600 mt-2">{{ $stats['ongoing'] ?? 0 }}</p>
                </div>
                <div class="bg-blue-100 rounded-full p-4">
                    <i class="fas fa-spinner text-2xl text-blue-600"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-gray-600">
                <span>In progress</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 card-hover border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 uppercase tracking-wide">Critical</p>
                    <p class="text-4xl font-bold text-red-600 mt-2">{{ $stats['critical'] ?? 0 }}</p>
                </div>
                <div class="bg-red-100 rounded-full p-4">
                    <i class="fas fa-exclamation-triangle text-2xl text-red-600"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-gray-600">
                <span>Immediate attention</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 card-hover border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 uppercase tracking-wide">Resolved</p>
                    <p class="text-4xl font-bold text-green-600 mt-2">{{ $stats['resolved'] ?? 0 }}</p>
                </div>
                <div class="bg-green-100 rounded-full p-4">
                    <i class="fas fa-check-circle text-2xl text-green-600"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-gray-600">
                <span>{{ $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0 }}% resolution rate</span>
            </div>
        </div>
    </section>

    <!-- All Issues Table -->
    <section class="bg-white rounded-2xl shadow-lg overflow-hidden mb-8">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900 flex items-center">
                <div class="bg-indigo-100 rounded-lg p-2 mr-3">
                    <i class="fas fa-list-check text-indigo-600"></i>
                </div>
                <span id="tableTitle">Pending Issues</span>
            </h2>
            <div class="text-sm text-gray-500">
                Showing <span id="visibleIssuesCount">0</span> of {{ $issues->count() }} issues
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200" id="issuesTable">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Client</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Issue Details</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Department</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Reported By</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Time</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Files</th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="issuesTableBody">
                    @forelse($issues as $issue)
                    <tr class="hover:bg-gray-50 transition issue-row {{ $issue->status === 'critical' ? 'critical-row' : '' }}" data-status="{{ $issue->status }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center">
                                    <span class="text-indigo-800 font-medium">{{ strtoupper(substr($issue->client_name, 0, 2)) }}</span>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $issue->client_name }}</div>
                                    <div class="text-sm text-gray-500">{{ $issue->incident_id }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-semibold text-gray-900">{{ $issue->issue_title }}</div>
                            <div class="text-sm text-gray-500 mt-1">{{ Str::limit($issue->issue_description, 50) }}</div>
                            @if($issue->status !== 'resolved')
                                @php
                                    $hoursSince = $issue->reported_at->diffInHours(now());
                                    $minutesUntil = max(0, 180 - $issue->reported_at->diffInMinutes(now()));
                                @endphp
                                @if($hoursSince < 3)
                                    <span class="inline-flex items-center gap-1 mt-2 px-2 py-1 bg-amber-100 text-amber-700 rounded-md text-xs font-medium">
                                        <i class="fas fa-clock"></i>
                                        {{ floor($minutesUntil / 60) }}h {{ $minutesUntil % 60 }}m until escalation
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 mt-2 px-2 py-1 bg-red-100 text-red-700 rounded-md text-xs font-medium">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Auto-escalated
                                    </span>
                                @endif
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($issue->department)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $issue->department_badge }}">
                                    @switch($issue->department)
                                        @case('Information Technology')
                                            <i class="fas fa-laptop-code mr-1"></i>
                                            @break
                                        @case('Technical Engineer')
                                            <i class="fas fa-tools mr-1"></i>
                                            @break
                                        @case('Specialist')
                                            <i class="fas fa-user-tie mr-1"></i>
                                            @break
                                        @case('Logistics')
                                            <i class="fas fa-truck mr-1"></i>
                                            @break
                                    @endswitch
                                    {{ $issue->department }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $issue->reported_by }}</div>
                            <div class="text-sm text-gray-500">{{ $issue->reporter_position }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">
                                <i class="fas fa-clock mr-1"></i>{{ $issue->reported_at->format('g:i A') }}
                            </div>
                            @if($issue->status !== 'resolved')
                                <div class="text-xs text-gray-400 mt-1">
                                    {{ $issue->reported_at->diffForHumans() }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="{{ $issue->status_color }} inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold">
                                <i class="fas fa-{{ $issue->status === 'resolved' ? 'check-circle' : ($issue->status === 'pending' ? 'clock' : ($issue->status === 'critical' ? 'exclamation-triangle' : 'spinner')) }} mr-1"></i>
                                {{ ucfirst($issue->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($issue->attachment_count > 0)
                                <span class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs font-medium">
                                    <i class="fas fa-paperclip mr-1"></i>
                                    {{ $issue->attachment_count }} {{ $issue->attachment_count === 1 ? 'file' : 'files' }}
                                </span>
                            @else
                                <span class="text-gray-400">No files</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button onclick="viewIssue({{ $issue->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                <i class="fas fa-eye mr-1"></i>View
                            </button>
                            @if($issue->status === 'pending')
                                <button onclick="acknowledgeIssue({{ $issue->id }})" class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-hand-paper mr-1"></i>Acknowledge
                                </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                            <p class="text-lg font-medium">No issues reported yet</p>
                            <p class="text-sm mt-1">Click "New Issue" to report your first issue</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Footer -->
    <footer class="mt-8 text-center text-gray-500 text-sm">
        <p>Report generated automatically • Last updated: <span id="lastUpdatedTime"></span></p>
        <p class="mt-1 text-xs">Issues automatically escalate to critical status after 3 hours</p>
    </footer>
</div>

<!-- New Issue Modal -->
<div id="issueModal" class="modal">
    <div class="modal-content">
        <div class="gradient-bg p-6 rounded-t-2xl">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-2">
                        <i class="fas fa-plus-circle text-xl text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Report New Issue</h3>
                        <p class="text-white text-opacity-80 text-sm mt-1">Fill in the details and attach files</p>
                    </div>
                </div>
                <button onclick="closeIssueModal()" class="text-white hover:bg-white hover:bg-opacity-20 rounded-lg p-2 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>

        <form id="issueForm" class="p-6 space-y-5" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label required">Client Name</label>
                    <select name="client_name" id="clientSelect" class="form-input" required>
                        <option value="" disabled selected>Select client</option>
                        <option value="Client A">Client A</option>
                        <option value="Client B">Client B</option>
                        <option value="Client C">Client C</option>
                        <option value="custom">+ Add Custom Client</option>
                    </select>
                </div>

                <div>
                    <label class="form-label required">Department</label>
                    <select name="department" class="form-input" required>
                        <option value="" disabled selected>Select department</option>
                        <option value="Information Technology">
                            <i class="fas fa-laptop-code"></i> Information Technology
                        </option>
                        <option value="Technical Engineer">Technical Engineer</option>
                        <option value="Specialist">Specialist</option>
                        <option value="Logistics">Logistics</option>
                    </select>
                </div>
            </div>

            <!-- Custom Client Name -->
            <div id="customClientField" class="hidden">
                <label class="form-label required">Custom Client Name</label>
                <input type="text" name="custom_client_name" class="form-input" placeholder="Enter new client name">
            </div>

            <div>
                <label class="form-label required">Issue Title</label>
                <input type="text" name="issue_title" class="form-input" placeholder="Brief description of the issue" required>
            </div>

            <div>
                <label class="form-label required">Issue Description</label>
                <textarea name="issue_description" rows="4" class="form-input" placeholder="Provide detailed information about the issue..." required></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label required">Reported By</label>
                    <input type="text" name="reported_by" class="form-input" placeholder="Your name" required>
                </div>

                <div>
                    <label class="form-label required">Position</label>
                    <input type="text" name="reporter_position" class="form-input" placeholder="Your position/role" required>
                </div>
            </div>

            <!-- File Upload Area -->
            <div>
                <label class="form-label">Attachments</label>
                <p class="text-xs text-gray-500 mb-2">Upload images, documents, or any relevant files (Max 10MB per file, up to 10 files)</p>
                
                <div class="file-upload-area" id="fileUploadArea">
                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                    <p class="text-sm font-medium text-gray-700">Drag and drop files here</p>
                    <p class="text-xs text-gray-500 mt-1">or</p>
                    <button type="button" onclick="document.getElementById('fileInput').click()" class="mt-3 px-4 py-2 bg-indigo-100 text-indigo-600 rounded-lg hover:bg-indigo-200 transition text-sm font-medium">
                        <i class="fas fa-folder-open mr-2"></i>Browse Files
                    </button>
                    <input type="file" id="fileInput" name="attachments[]" multiple class="hidden" accept="*/*">
                </div>

                <!-- File Preview Container -->
                <div id="filePreviewContainer" class="mt-4 space-y-2"></div>
            </div>

            <div class="flex gap-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeIssueModal()" class="flex-1 px-4 py-3 rounded-lg font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
                <button type="submit" class="flex-1 px-4 py-3 rounded-lg font-medium bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    <i class="fas fa-paper-plane mr-2"></i>Submit Issue
                </button>
            </div>
        </form>
    </div>
</div>

<!-- View Issue Modal -->
<div id="viewIssueModal" class="modal">
    <div class="modal-content">
        <div class="gradient-bg p-6 rounded-t-2xl">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-2">
                        <i class="fas fa-eye text-xl text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Issue Details</h3>
                        <p class="text-white text-opacity-80 text-sm mt-1" id="viewIssueId">Loading...</p>
                    </div>
                </div>
                <button onclick="closeViewIssueModal()" class="text-white hover:bg-white hover:bg-opacity-20 rounded-lg p-2 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>

        <div class="p-6">
            <!-- Issue Information -->
            <div class="mb-6">
                <h4 class="text-lg font-bold text-gray-900 mb-4">Issue Information</h4>
                <div class="bg-gray-50 rounded-lg p-4 space-y-2">
                    <div class="info-row">
                        <span class="info-label">Client Name:</span>
                        <span class="info-value" id="viewClientName">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Department:</span>
                        <span class="info-value" id="viewDepartment">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Issue Title:</span>
                        <span class="info-value" id="viewIssueTitle">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Description:</span>
                        <span class="info-value" id="viewIssueDescription">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Reported By:</span>
                        <span class="info-value" id="viewReportedBy">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Position:</span>
                        <span class="info-value" id="viewReporterPosition">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Reported At:</span>
                        <span class="info-value" id="viewReportedAt">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value capitalize" id="viewStatus">-</span>
                    </div>
                </div>
            </div>

            <!-- Attachments Section -->
            <div id="attachmentsSection" class="mb-6" style="display: none;">
                <h4 class="text-lg font-bold text-gray-900 mb-4">
                    <i class="fas fa-paperclip mr-2 text-gray-600"></i>Attachments
                </h4>
                <div id="attachmentsGrid" class="attachment-grid"></div>
            </div>

            <!-- Resolution Actions -->
            <div id="resolutionSection" class="mb-6">
                <h4 class="text-lg font-bold text-gray-900 mb-4">Resolution Actions</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="border-2 border-gray-200 hover:border-indigo-600 rounded-xl p-4 cursor-pointer transition" onclick="selectResolutionOption('service-report')" id="optionServiceReport">
                        <div class="flex items-start gap-4">
                            <div class="bg-indigo-100 rounded-lg p-3 flex-shrink-0">
                                <i class="fas fa-file-contract text-2xl text-indigo-600"></i>
                            </div>
                            <div>
                                <h5 class="font-bold text-gray-900 mb-1">Submit Service Report</h5>
                                <p class="text-sm text-gray-600">Create detailed service report</p>
                            </div>
                        </div>
                    </div>

                    <div class="border-2 border-gray-200 hover:border-green-600 rounded-xl p-4 cursor-pointer transition" onclick="selectResolutionOption('resolution-notes')" id="optionResolutionNotes">
                        <div class="flex items-start gap-4">
                            <div class="bg-green-100 rounded-lg p-3 flex-shrink-0">
                                <i class="fas fa-sticky-note text-2xl text-green-600"></i>
                            </div>
                            <div>
                                <h5 class="font-bold text-gray-900 mb-1">Add Resolution Notes</h5>
                                <p class="text-sm text-gray-600">Quick resolution with notes</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resolution Form -->
                <div id="resolutionNotesForm" style="display: none;">
                    <form id="resolveIssueForm">
                        @csrf
                        <input type="hidden" name="issue_id" id="resolveIssueId">
                        <input type="hidden" name="resolution_type" id="resolutionType">
                        
                        <div class="mb-4">
                            <label class="form-label required">Assisted Through</label>
                            <select name="assisted_through" class="form-input" required>
                                <option value="">Select option</option>
                                <option value="Viber">Viber</option>
                                <option value="Messenger">Messenger</option>
                                <option value="WhatsApp">WhatsApp</option>
                                <option value="Onsite">Onsite</option>
                                <option value="AnyDesk">AnyDesk</option>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label required">Resolved By</label>
                            <input type="text" name="resolved_by" class="form-input" placeholder="Your name" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label required">Resolution Notes</label>
                            <textarea name="resolution_notes" rows="4" class="form-input" placeholder="Describe how the issue was resolved..." required></textarea>
                        </div>

                        <div class="flex gap-3">
                            <button type="button" onclick="cancelResolution()" class="flex-1 px-4 py-3 rounded-lg font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button type="submit" class="flex-1 px-4 py-3 rounded-lg font-medium bg-green-600 text-white hover:bg-green-700 transition">
                                <i class="fas fa-check mr-2"></i>Mark as Resolved
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Resolved Info -->
            <div id="resolvedInfo" class="mb-6" style="display: none;">
                <h4 class="text-lg font-bold text-gray-900 mb-4">Resolution Details</h4>
                <div class="bg-green-50 border-2 border-green-200 rounded-lg p-4 space-y-2">
                    <div class="info-row">
                        <span class="info-label">Resolved By:</span>
                        <span class="info-value" id="viewResolvedBy">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Resolved At:</span>
                        <span class="info-value" id="viewResolvedAt">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Assisted Through:</span>
                        <span class="info-value" id="viewAssistedThrough">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Resolution Notes:</span>
                        <span class="info-value" id="viewResolutionNotes">-</span>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button onclick="closeViewIssueModal()" class="px-6 py-3 rounded-lg font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition">
                    <i class="fas fa-times mr-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // File upload handling
    let selectedFiles = [];
    const maxFiles = 10;
    const maxFileSize = 10 * 1024 * 1024; // 10MB

    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('fileInput');
        const fileUploadArea = document.getElementById('fileUploadArea');
        const clientSelect = document.getElementById('clientSelect');
        const customClientField = document.getElementById('customClientField');

        // Client select handler
        if (clientSelect && customClientField) {
            clientSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    customClientField.classList.remove('hidden');
                    customClientField.querySelector('input').required = true;
                } else {
                    customClientField.classList.add('hidden');
                    customClientField.querySelector('input').required = false;
                    customClientField.querySelector('input').value = '';
                }
            });
        }

        // File input change handler
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                handleFiles(e.target.files);
            });
        }

        // Drag and drop handlers
        if (fileUploadArea) {
            fileUploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('drag-over');
            });

            fileUploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                this.classList.remove('drag-over');
            });

            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('drag-over');
                handleFiles(e.dataTransfer.files);
            });
        }

        // Auto-load pending issues
        filterIssues('pending');
    });

    function handleFiles(files) {
        const fileArray = Array.from(files);
        
        if (selectedFiles.length + fileArray.length > maxFiles) {
            Swal.fire({
                icon: 'warning',
                title: 'Too Many Files',
                text: `You can only upload up to ${maxFiles} files`,
                confirmButtonColor: '#667eea',
            });
            return;
        }

        fileArray.forEach(file => {
            if (file.size > maxFileSize) {
                Swal.fire({
                    icon: 'warning',
                    title: 'File Too Large',
                    text: `${file.name} exceeds the 10MB limit`,
                    confirmButtonColor: '#667eea',
                });
                return;
            }
            selectedFiles.push(file);
        });

        updateFilePreview();
    }

    function updateFilePreview() {
        const container = document.getElementById('filePreviewContainer');
        container.innerHTML = '';

        selectedFiles.forEach((file, index) => {
            const preview = document.createElement('div');
            preview.className = 'file-preview';
            
            const icon = getFileIcon(file.type);
            const size = formatFileSize(file.size);

            preview.innerHTML = `
                <div class="file-preview-icon">
                    <i class="fas ${icon} text-indigo-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate">${file.name}</p>
                    <p class="text-xs text-gray-500">${size}</p>
                </div>
                <button type="button" onclick="removeFile(${index})" class="flex-shrink-0 text-red-600 hover:text-red-800">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            container.appendChild(preview);
        });
    }

    function removeFile(index) {
        selectedFiles.splice(index, 1);
        updateFilePreview();
    }

    function getFileIcon(mimeType) {
        if (mimeType.startsWith('image/')) return 'fa-image';
        if (mimeType.startsWith('video/')) return 'fa-video';
        if (mimeType.startsWith('audio/')) return 'fa-music';
        if (mimeType.includes('pdf')) return 'fa-file-pdf';
        if (mimeType.includes('word')) return 'fa-file-word';
        if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return 'fa-file-excel';
        if (mimeType.includes('powerpoint') || mimeType.includes('presentation')) return 'fa-file-powerpoint';
        if (mimeType.includes('zip') || mimeType.includes('rar')) return 'fa-file-archive';
        return 'fa-file';
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    // Date and time
    const now = new Date();
    const dateOptions = { year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit' };
    if (document.getElementById('currentDate')) {
        document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', dateOptions);
    }
    if (document.getElementById('lastUpdated')) {
        document.getElementById('lastUpdated').textContent = now.toLocaleTimeString('en-US', timeOptions);
    }
    if (document.getElementById('lastUpdatedTime')) {
        document.getElementById('lastUpdatedTime').textContent = now.toLocaleTimeString('en-US', timeOptions);
    }

    let selectedResolutionOption = null;
    let currentIssueData = null;

    // Modal handlers
    function openIssueModal() {
        document.getElementById('issueModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeIssueModal() {
        document.getElementById('issueModal').classList.remove('show');
        document.body.style.overflow = 'auto';
        document.getElementById('issueForm').reset();
        selectedFiles = [];
        updateFilePreview();
        
        const customClientField = document.getElementById('customClientField');
        if (customClientField) customClientField.classList.add('hidden');
    }

    function closeViewIssueModal() {
        document.getElementById('viewIssueModal').classList.remove('show');
        document.body.style.overflow = 'auto';
        selectedResolutionOption = null;
        currentIssueData = null;
        document.getElementById('resolutionNotesForm').style.display = 'none';
        document.getElementById('optionServiceReport').classList.remove('selected');
        document.getElementById('optionResolutionNotes').classList.remove('selected');
    }

    window.onclick = function(event) {
        const issueModal = document.getElementById('issueModal');
        const viewModal = document.getElementById('viewIssueModal');
        if (event.target === issueModal) closeIssueModal();
        if (event.target === viewModal) closeViewIssueModal();
    }

    // View issue
    async function viewIssue(issueId) {
        try {
            const response = await fetch(`/issues/${issueId}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const data = await response.json();

            if (data.success) {
                currentIssueData = data.issue;
                populateViewModal(data.issue);
                document.getElementById('viewIssueModal').classList.add('show');
                document.body.style.overflow = 'hidden';
            } else {
                throw new Error(data.message || 'Failed to load issue details');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Failed to load issue details',
                confirmButtonColor: '#667eea',
            });
        }
    }

    function populateViewModal(issue) {
        document.getElementById('viewIssueId').textContent = issue.incident_id;
        document.getElementById('viewClientName').textContent = issue.client_name;
        document.getElementById('viewIssueTitle').textContent = issue.issue_title;
        document.getElementById('viewIssueDescription').textContent = issue.issue_description;
        document.getElementById('viewReportedBy').textContent = issue.reported_by;
        document.getElementById('viewReporterPosition').textContent = issue.reporter_position;
        document.getElementById('viewReportedAt').textContent = new Date(issue.reported_at).toLocaleString();
        
        // Department badge
        if (issue.department) {
            const deptIcons = {
                'Information Technology': 'fa-laptop-code',
                'Technical Engineer': 'fa-tools',
                'Specialist': 'fa-user-tie',
                'Logistics': 'fa-truck'
            };
            const icon = deptIcons[issue.department] || 'fa-building';
            document.getElementById('viewDepartment').innerHTML = `
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold ${issue.department_badge}">
                    <i class="fas ${icon} mr-1"></i>${issue.department}
                </span>
            `;
        } else {
            document.getElementById('viewDepartment').textContent = '-';
        }
        
        const statusBadge = `<span class="${issue.status_color} inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold">${issue.status}</span>`;
        document.getElementById('viewStatus').innerHTML = statusBadge;

        // Handle attachments
        const attachmentsSection = document.getElementById('attachmentsSection');
        const attachmentsGrid = document.getElementById('attachmentsGrid');
        
        if (issue.attachments && issue.attachments.length > 0) {
            attachmentsSection.style.display = 'block';
            attachmentsGrid.innerHTML = '';
            
            issue.attachments.forEach(attachment => {
                const isImage = attachment.mime_type.startsWith('image/');
                const item = document.createElement('div');
                item.className = 'attachment-item';
                
                if (isImage) {
                    item.innerHTML = `
                        <a href="/storage/${attachment.path}" target="_blank">
                            <img src="/storage/${attachment.path}" alt="${attachment.original_name}" class="attachment-image">
                            <div class="p-2 bg-white border-t">
                                <p class="text-xs text-gray-600 truncate">${attachment.original_name}</p>
                            </div>
                        </a>
                    `;
                } else {
                    const icon = getFileIcon(attachment.mime_type);
                    item.innerHTML = `
                        <a href="/storage/${attachment.path}" target="_blank" class="attachment-file">
                            <i class="fas ${icon} text-3xl text-indigo-600 mb-2"></i>
                            <p class="text-xs text-gray-600 px-2 text-center truncate w-full">${attachment.original_name}</p>
                        </a>
                    `;
                }
                
                attachmentsGrid.appendChild(item);
            });
        } else {
            attachmentsSection.style.display = 'none';
        }

        if (issue.status === 'resolved') {
            document.getElementById('resolutionSection').style.display = 'none';
            document.getElementById('resolvedInfo').style.display = 'block';
            document.getElementById('viewResolvedBy').textContent = issue.resolved_by || '-';
            document.getElementById('viewResolvedAt').textContent = issue.resolved_at ? new Date(issue.resolved_at).toLocaleString() : '-';
            document.getElementById('viewAssistedThrough').textContent = issue.assisted_through || '-';
            document.getElementById('viewResolutionNotes').textContent = issue.resolution_notes || '-';
        } else {
            document.getElementById('resolutionSection').style.display = 'block';
            document.getElementById('resolvedInfo').style.display = 'none';
        }

        document.getElementById('resolveIssueId').value = issue.id;
    }

    // Acknowledge issue
    async function acknowledgeIssue(issueId) {
        const { value: acknowledgedBy } = await Swal.fire({
            title: 'Acknowledge Issue',
            input: 'text',
            inputLabel: 'Your name',
            inputPlaceholder: 'Enter your name',
            showCancelButton: true,
            confirmButtonColor: '#667eea',
            cancelButtonColor: '#6b7280',
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to enter your name!';
                }
            }
        });

        if (acknowledgedBy) {
            try {
                const response = await fetch('/issues/acknowledge', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        issue_id: issueId,
                        acknowledged_by: acknowledgedBy
                    })
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Issue Acknowledged',
                        text: 'Issue moved to ongoing status',
                        confirmButtonColor: '#667eea',
                        timer: 2000,
                        timerProgressBar: true,
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Failed to acknowledge issue',
                    confirmButtonColor: '#667eea',
                });
            }
        }
    }

    // Resolution handlers
    function selectResolutionOption(option) {
        selectedResolutionOption = option;
        document.getElementById('optionServiceReport').classList.remove('selected');
        document.getElementById('optionResolutionNotes').classList.remove('selected');
        
        if (option === 'service-report') {
            document.getElementById('optionServiceReport').classList.add('selected');
            
            Swal.fire({
                title: 'Redirect to Service Report',
                text: 'You will be redirected to create a service report for this issue.',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#667eea',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Continue',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `/service-report?issue_id=${currentIssueData.id}`;
                } else {
                    document.getElementById('optionServiceReport').classList.remove('selected');
                    selectedResolutionOption = null;
                }
            });
            
        } else if (option === 'resolution-notes') {
            document.getElementById('optionResolutionNotes').classList.add('selected');
            document.getElementById('resolutionNotesForm').style.display = 'block';
            document.getElementById('resolutionType').value = 'notes';
        }
    }

    function cancelResolution() {
        selectedResolutionOption = null;
        document.getElementById('resolutionNotesForm').style.display = 'none';
        document.getElementById('optionServiceReport').classList.remove('selected');
        document.getElementById('optionResolutionNotes').classList.remove('selected');
        document.getElementById('resolveIssueForm').reset();
    }

    // Form submissions
    document.getElementById('resolveIssueForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitButton = this.querySelector('button[type="submit"]');
        const originalText = submitButton.innerHTML;
        
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';

        try {
            const response = await fetch('/issues/resolve', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Issue has been marked as resolved',
                    confirmButtonColor: '#667eea',
                    timer: 3000,
                    timerProgressBar: true,
                }).then(() => {
                    closeViewIssueModal();
                    location.reload();
                });
            } else {
                throw new Error(data.message || 'Failed to resolve issue');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: error.message || 'Something went wrong!',
                confirmButtonColor: '#667eea',
            });
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
        }
    });

    document.getElementById('issueForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // Add selected files to form data
        selectedFiles.forEach((file, index) => {
            formData.append('attachments[]', file);
        });
        
        const submitButton = this.querySelector('button[type="submit"]');
        const originalText = submitButton.innerHTML;
        
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';

        try {
            const response = await fetch('{{ route("issues.store") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Issue has been reported successfully',
                    confirmButtonColor: '#667eea',
                    timer: 3000,
                    timerProgressBar: true,
                }).then(() => {
                    closeIssueModal();
                    location.reload();
                });
            } else {
                throw new Error(data.message || 'Failed to submit issue');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: error.message || 'Something went wrong!',
                confirmButtonColor: '#667eea',
            });
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
        }
    });

    // Filter issues
    function filterIssues(type) {
        const allBtn = document.getElementById('filterAll');
        const resolvedBtn = document.getElementById('filterResolved');
        const pendingBtn = document.getElementById('filterPending');
        const ongoingBtn = document.getElementById('filterOngoing');
        const criticalBtn = document.getElementById('filterCritical');
        const issueRows = document.querySelectorAll('.issue-row');
        const tableTitle = document.getElementById('tableTitle');

        [allBtn, resolvedBtn, pendingBtn, ongoingBtn, criticalBtn].forEach(btn => {
            if (btn) btn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-gray-200 text-gray-700';
        });

        let visibleCount = 0;

        if (type === 'all') {
            allBtn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-indigo-600 text-indigo-600';
            tableTitle.textContent = 'All Reported Issues';
            issueRows.forEach(row => { row.style.display = 'table-row'; visibleCount++; });
        } else if (type === 'resolved') {
            resolvedBtn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-green-500 text-green-600';
            tableTitle.textContent = 'Resolved Issues';
            issueRows.forEach(row => {
                if (row.dataset.status === 'resolved') { row.style.display = 'table-row'; visibleCount++; }
                else row.style.display = 'none';
            });
        } else if (type === 'pending') {
            pendingBtn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-amber-500 text-amber-600';
            tableTitle.textContent = 'Pending Issues';
            issueRows.forEach(row => {
                if (row.dataset.status === 'pending') { row.style.display = 'table-row'; visibleCount++; }
                else row.style.display = 'none';
            });
        } else if (type === 'ongoing') {
            ongoingBtn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-blue-500 text-blue-600';
            tableTitle.textContent = 'Ongoing Issues';
            issueRows.forEach(row => {
                if (row.dataset.status === 'ongoing') { row.style.display = 'table-row'; visibleCount++; }
                else row.style.display = 'none';
            });
        } else if (type === 'critical') {
            criticalBtn.className = 'px-5 py-2.5 rounded-lg font-medium bg-white shadow-sm hover:shadow-md transition border-2 border-red-500 text-red-600';
            tableTitle.textContent = 'Critical Issues';
            issueRows.forEach(row => {
                if (row.dataset.status === 'critical') { row.style.display = 'table-row'; visibleCount++; }
                else row.style.display = 'none';
            });
        }

        if (document.getElementById('visibleIssuesCount')) {
            document.getElementById('visibleIssuesCount').textContent = visibleCount;
        }
    }

    // Auto refresh every 5 minutes
    setInterval(function() {
        location.reload();
    }, 300000);
</script>

@endsection