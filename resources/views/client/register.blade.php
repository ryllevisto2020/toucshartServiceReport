@extends('layouts.app')
@section('content')
    <header class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">User Account Client Management System</h1>
        <p class="text-gray-600 mt-2">Manage your medtech/accounting clients efficiently</p>
    </header>

    @if (session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
            {{ session('error') }}
        </div>
    @endif

    <!-- Controls and Stats -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
            <div class="mb-4 md:mb-0">
                <h2 class="text-xl font-semibold text-gray-800">Client Directory</h2>
                <p class="text-gray-600">Total Clients: <span class="font-medium">{{ $hospitals->total() }}</span></p>
            </div>
            <div class="flex space-x-3">
                <div class="relative">
                    <form method="GET" action="{{ route('client.register.form') }}" id="searchForm">
                        <input type="text" name="search" placeholder="Search clients..." 
                            value="{{ request('search') }}"
                            class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </form>
                </div>
                <button id="addClientBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center transition-colors">
                    <i class="fas fa-user-plus mr-2"></i>
                    Add Client
                </button>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-lg shadow-md p-4">
        <div class="flex justify-center space-x-4">

            <!-- Employee Tab -->
            <a href="{{route('register.form')}}"
            class="px-6 py-2 rounded-lg font-medium 
            {{ request()->routeIs('employees.*') ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                <i class="fas fa-users mr-2"></i>
                Employees
            </a>

            <!-- Client Tab -->
            <a href="{{route('client.register.form')}}"
            class="px-6 py-2 rounded-lg font-medium 
            {{ request()->routeIs('clients.*') ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                <i class="fas fa-user-tie mr-2"></i>
                Clients
            </a>

        </div>
    </div>

    <!-- Client Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client Name</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Position</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($hospitals as $hospital)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center cursor-pointer view-client" data-client-id="{{ $hospital->id }}">
                                @if($hospital->profile_picture)
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <img src="{{ Storage::url($hospital->profile_picture) }}" 
                                             alt="{{ $hospital->client_name }}"
                                             class="h-10 w-10 rounded-full object-cover">
                                    </div>
                                @else
                                    <div class="flex-shrink-0 h-10 w-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold">
                                        {{ $hospital->initials }}
                                    </div>
                                @endif
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $hospital->client_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-600">{{ $hospital->email }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">
                                    {{ $hospital->position }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($hospital->status === 'active')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    Active
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                            <button type="button" onclick="toggleLoginAccess({{ $hospital->id }})" 
                                    class="px-3 py-1 text-xs rounded {{ $hospital->login_enabled ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200' }}">
                                {{ $hospital->login_enabled ? 'Disable Login' : 'Enable Login' }}
                            </button>

                            <button class="text-blue-600 hover:text-blue-800 edit-client" data-client-id="{{ $hospital->id }}">
                                <i class="fas fa-edit"></i>
                            </button>

                            <form action="{{ route('client.users.destroy', $hospital->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this client?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                            No clients found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($hospitals->hasPages())
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-gray-700">
                        Showing <span class="font-medium">{{ $hospitals->firstItem() }}</span> to 
                        <span class="font-medium">{{ $hospitals->lastItem() }}</span> of 
                        <span class="font-medium">{{ $hospitals->total() }}</span> results
                    </p>
                </div>
                <div>
                    {{ $hospitals->links() }}
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Add Client Modal -->
    <div id="addClientModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="flex items-center justify-between p-6 border-b border-gray-200 sticky top-0 bg-white">
                <h3 class="text-xl font-semibold text-gray-800">Add New Client</h3>
                <button id="closeModal" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6">
                <form class="mt-6 space-y-6" method="POST" action="{{ route('client.register.submit') }}" enctype="multipart/form-data" id="addClientForm">
                    @csrf

                    <!-- Profile Picture -->
                    <div>
                        <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-2">Profile Picture</label>
                        <div class="flex items-center space-x-4">
                            <div id="profilePreview" class="flex-shrink-0 h-20 w-20 bg-gray-200 rounded-full flex items-center justify-center text-gray-500">
                                <i class="fas fa-user text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" 
                                      class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-600 file:text-white hover:file:bg-blue-700">
                                <p class="text-xs text-gray-500 mt-1">PNG, JPG, JPEG up to 5MB</p>
                            </div>
                        </div>
                        @error('profile_picture')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Client Name -->
                    <div>
                        <label for="client_name" class="block text-sm font-medium text-gray-700 mb-1">
                            Client Location <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <select id="client_name" name="client_name" required
                                    class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 bg-white text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="">-- Select a Client Location --</option>
                                @foreach($availableLocations as $location)
                                    <option value="{{ $location }}" {{ old('client_name') == $location ? 'selected' : '' }}>
                                        {{ $location }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/>
                                </svg>
                            </div>
                        </div>
                        @if($availableLocations->isEmpty())
                            <p class="mt-2 text-sm text-amber-600 bg-amber-50 p-2 rounded">
                                <i class="fas fa-info-circle mr-1"></i>
                                All client locations already have accounts. No locations available.
                            </p>
                        @endif
                        @error('client_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">
                            <i class="fas fa-building mr-1"></i>
                            Only locations from the Machine database that don't have accounts yet are shown.
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input id="email" name="email" type="email" autocomplete="email" required 
                              class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                              placeholder="Email address" value="{{ old('email') }}">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Position -->
                    <div>
                        <label for="position" class="block text-sm font-medium text-gray-700 mb-1">Position</label>
                        <select id="position" name="position" required
                              class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <option value="">Select Position</option>
                            <option value="Medtech" {{ old('position') == 'Medtech' ? 'selected' : '' }}>Medtech</option>
                            <option value="Accounting" {{ old('position') == 'Accounting' ? 'selected' : '' }}>Accounting</option>
                        </select>
                        @error('position')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Fields -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" required 
                                  class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                  placeholder="Password">
                            @error('password')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required 
                                  class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                  placeholder="Confirm Password">
                        </div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="flex items-center">
                        <input id="terms" name="terms" type="checkbox" required
                              class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="terms" class="ml-2 block text-sm text-gray-900">
                            I agree to the <a href="#" class="text-blue-600 hover:text-blue-500">Terms and Conditions</a>
                        </label>
                    </div>
                    @error('terms')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div>
                        <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Register Client
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Profile Modal -->
    <div id="viewProfileModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-gray-200 sticky top-0 bg-white">
                <h3 class="text-xl font-semibold text-gray-800">Client Profile</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="p-6" id="profileModalContent">
                <!-- Profile content will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div id="editProfileModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-gray-200 sticky top-0 bg-white">
                <h3 class="text-xl font-semibold text-gray-800">Edit Client Profile</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <div class="p-6" id="editModalContent">
                <!-- Edit form will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <script>
        const addClientBtn = document.getElementById('addClientBtn');
        const addClientModal = document.getElementById('addClientModal');
        const closeModal = document.getElementById('closeModal');
        const viewProfileModal = document.getElementById('viewProfileModal');
        const editProfileModal = document.getElementById('editProfileModal');

        // Open add client modal
        addClientBtn.addEventListener('click', () => {
            addClientModal.classList.remove('hidden');
        });

        // Close add client modal
        closeModal.addEventListener('click', () => {
            addClientModal.classList.add('hidden');
        });

        // Close modals when clicking outside
        [addClientModal, viewProfileModal, editProfileModal].forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });

        // View Profile functionality
        document.querySelectorAll('.view-client').forEach(button => {
            button.addEventListener('click', function() {
                const clientId = this.getAttribute('data-client-id');
                loadClientProfile(clientId);
            });
        });

        // Edit Profile functionality
        document.querySelectorAll('.edit-client').forEach(button => {
            button.addEventListener('click', function() {
                const clientId = this.getAttribute('data-client-id');
                loadEditForm(clientId);
            });
        });

        function loadClientProfile(clientId) {
            fetch(`/clients/${clientId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('profileModalContent').innerHTML = html;
                    viewProfileModal.classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error loading profile:', error);
                    alert('Error loading profile');
                });
        }

        function loadEditForm(clientId) {
            fetch(`/clients/${clientId}/edit`)
                .then(response => response.json())
                .then(client => {
                    const formHtml = `
                        <form method="POST" action="/clients/${client.id}" enctype="multipart/form-data" id="editClientForm">
                            @csrf
                            @method('PUT')
                            
                            <div class="space-y-4">
                                <!-- Profile Picture -->
                                <div>
                                    <label for="edit_profile_picture" class="block text-sm font-medium text-gray-700 mb-2">Profile Picture</label>
                                    <div class="flex items-center space-x-4">
                                        <div id="editProfilePreview" class="flex-shrink-0 h-20 w-20">
                                            ${client.profile_picture ? 
                                                `<img src="/storage/${client.profile_picture}" class="h-20 w-20 rounded-full object-cover" alt="Current Profile">` :
                                                `<div class="h-20 w-20 bg-blue-500 rounded-full flex items-center justify-center text-white text-xl font-bold">
                                                    ${client.client_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase()}
                                                </div>`
                                            }
                                        </div>
                                        <div class="flex-1">
                                            <input type="file" id="edit_profile_picture" name="profile_picture" accept="image/*" 
                                                  class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-600 file:text-white hover:file:bg-blue-700">
                                            <p class="text-xs text-gray-500 mt-1">PNG, JPG, JPEG up to 5MB</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Client Name -->
                                <div>
                                    <label for="edit_client_name" class="block text-sm font-medium text-gray-700 mb-1">Client Name</label>
                                    <input id="edit_client_name" name="client_name" type="text" required value="${client.client_name}"
                                          class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>

                                <!-- Email -->
                                <div>
                                    <label for="edit_email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <input id="edit_email" name="email" type="email" required value="${client.email}"
                                          class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>

                                <!-- Position -->
                                <div>
                                    <label for="edit_position" class="block text-sm font-medium text-gray-700 mb-1">Position</label>
                                    <select id="edit_position" name="position" required
                                            class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                        <option value="">Select Position</option>
                                        <option value="Medtech" ${client.position == 'Medtech' ? 'selected' : ''}>Medtech</option>
                                        <option value="Accounting" ${client.position == 'Accounting' ? 'selected' : ''}>Accounting</option>
                                    </select>
                                </div>

                                <!-- Status -->
                                <div>
                                    <label for="edit_status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                    <select id="edit_status" name="status" required
                                            class="appearance-none rounded-lg relative block w-full px-3 py-2 border border-gray-300 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                        <option value="active" ${client.status == 'active' ? 'selected' : ''}>Active</option>
                                        <option value="inactive" ${client.status == 'inactive' ? 'selected' : ''}>Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-gray-200">
                                <button type="button" onclick="closeEditModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                    Cancel
                                </button>
                                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    `;
                    
                    document.getElementById('editModalContent').innerHTML = formHtml;
                    editProfileModal.classList.remove('hidden');
                    
                    // Add event listener for profile picture preview
                    const editProfilePictureInput = document.getElementById('edit_profile_picture');
                    const editProfilePreview = document.getElementById('editProfilePreview');
                    
                    if (editProfilePictureInput) {
                        editProfilePictureInput.addEventListener('change', function(e) {
                            const file = e.target.files[0];
                            if (file) {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    editProfilePreview.innerHTML = `<img src="${e.target.result}" class="h-20 w-20 rounded-full object-cover" alt="Profile Preview">`;
                                };
                                reader.readAsDataURL(file);
                            }
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading edit form:', error);
                    alert('Error loading edit form');
                });
        }

        function closeViewModal() {
            viewProfileModal.classList.add('hidden');
        }

        function closeEditModal() {
            editProfileModal.classList.add('hidden');
        }

        // Preview profile picture in add modal
        const profilePictureInput = document.getElementById('profile_picture');
        const profilePreview = document.getElementById('profilePreview');

        if (profilePictureInput) {
            profilePictureInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        profilePreview.innerHTML = `<img src="${e.target.result}" class="h-20 w-20 rounded-full object-cover" alt="Profile Preview">`;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        function toggleLoginAccess(clientId) {
            if (confirm('Are you sure you want to toggle login access for this client?')) {
                fetch(`/clients/${clientId}/toggle-login-access`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.success || data.error);
                    location.reload();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred');
                });
            }
        }
    </script>
@endsection