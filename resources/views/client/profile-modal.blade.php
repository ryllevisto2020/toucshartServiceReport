<div class="space-y-6">
    <!-- Client Header with Stats -->
    <div class="flex items-start space-x-6">
        <div class="flex-shrink-0">
            @if($hospital->profile_picture)
                <img src="{{ Storage::url($hospital->profile_picture) }}" 
                     alt="{{ $hospital->client_name }}"
                     class="h-24 w-24 rounded-full object-cover border-4 border-white shadow-lg">
            @else
                <div class="h-24 w-24 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white text-3xl font-bold shadow-lg">
                    {{ $hospital->initials }}
                </div>
            @endif
        </div>
        
        <div class="flex-1">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">{{ $hospital->client_name }}</h2>
                    <div class="flex items-center mt-1 space-x-4">
                        <span class="text-sm text-gray-600">
                            <i class="fas fa-envelope mr-2 text-gray-400"></i>
                            {{ $hospital->email }}
                        </span>
                        <span class="text-sm text-gray-600">
                            <i class="fas fa-briefcase mr-2 text-gray-400"></i>
                            {{ $hospital->position }}
                        </span>
                    </div>
                </div>
                <div class="flex space-x-2">
                    <span class="px-3 py-1 text-xs font-medium rounded-full 
                        {{ $hospital->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ ucfirst($hospital->status) }}
                    </span>
                    <span class="px-3 py-1 text-xs font-medium rounded-full 
                        {{ $hospital->login_enabled ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                        {{ $hospital->login_enabled ? 'Login Enabled' : 'Login Disabled' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Machines Overview -->
    <div class="border-t border-gray-200 pt-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-microscope mr-2 text-blue-500"></i>
                Machines at {{ $hospital->client_name }}
            </h3>
            <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                {{ isset($machines) ? $machines->count() : 0 }} Machines
            </span>
        </div>

        @if(isset($machines) && $machines->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($machines as $machine)
                    <div class="bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition-colors">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">{{ $machine->name }}</h4>
                                <p class="text-sm text-gray-600 mt-1">{{ $machine->model }}</p>
                                <div class="flex items-center mt-2 space-x-2">
                                    <span class="px-2 py-1 text-xs rounded-full bg-{{ $machine->status_color }}-100 text-{{ $machine->status_color }}-800">
                                        {{ $machine->status }}
                                    </span>
                                    @if($machine->next_service_date)
                                        <span class="px-2 py-1 text-xs rounded-full bg-{{ $machine->pms_status_color }}-100 text-{{ $machine->pms_status_color }}-800">
                                            {{ $machine->service_status }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            @if($machine->serial_number)
                                <span class="text-xs text-gray-500">
                                    SN: {{ $machine->serial_number }}
                                </span>
                            @endif
                        </div>
                        @if($machine->next_service_date)
                            <div class="mt-3 text-xs text-gray-500 border-t border-gray-200 pt-2">
                                <i class="fas fa-calendar mr-1"></i>
                                Next Service: {{ $machine->next_service_date->format('M d, Y') }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-8 bg-gray-50 rounded-lg">
                <i class="fas fa-tools text-4xl text-gray-400 mb-2"></i>
                <p class="text-gray-500">No machines found for this client location.</p>
            </div>
        @endif
    </div>

    <!-- Account Details -->
    @if($hospital->last_login_at || $hospital->last_login_ip)
    <div class="border-t border-gray-200 pt-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-shield-alt mr-2 text-gray-500"></i>
            Account Activity
        </h3>
        <div class="bg-gray-50 rounded-lg p-4 space-y-2">
            @if($hospital->last_login_at)
                <p class="text-sm text-gray-600">
                    <i class="fas fa-clock mr-2 text-gray-400"></i>
                    Last Login: {{ $hospital->last_login_at->format('F d, Y \a\t h:i A') }}
                </p>
            @endif
            @if($hospital->last_login_ip)
                <p class="text-sm text-gray-600">
                    <i class="fas fa-network-wired mr-2 text-gray-400"></i>
                    Last IP: {{ $hospital->last_login_ip }}
                </p>
            @endif
        </div>
    </div>
    @endif
</div>