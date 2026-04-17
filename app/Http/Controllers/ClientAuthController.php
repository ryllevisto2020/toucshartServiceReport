<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Hospital;
use App\Models\Machine;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;


class ClientAuthController extends Controller
{
    /**
     * Show registration form with client list and available locations
     */
    public function showRegistrationForm(Request $request)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized access');
        }

        // Get all client locations that don't have a hospital account yet
        $availableLocations = Machine::select('client_location')
            ->distinct()
            ->whereNotNull('client_location')
            ->whereNotIn('client_location', function($query) {
                $query->select('client_name')->from('hospitals');
            })
            ->orderBy('client_location')
            ->pluck('client_location');

        // Get existing hospital clients with pagination
        $query = Hospital::query();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $hospitals = $query->latest()->paginate(10)->withQueryString();
        
        return view('client.register', compact('hospitals', 'availableLocations'));
    }

    /**
     * Register new client from machine location
     */
    public function register(Request $request)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'client_name' => [
                'required',
                'string',
                'max:255',
                'unique:hospitals,client_name',
                function ($attribute, $value, $fail) {
                    // Verify that this location exists in machines and isn't already used
                    $exists = Machine::where('client_location', $value)->exists();
                    if (!$exists) {
                        $fail('The selected client location does not exist in the system.');
                    }
                    
                    $alreadyUsed = Hospital::where('client_name', $value)->exists();
                    if ($alreadyUsed) {
                        $fail('This client location already has an account.');
                    }
                },
            ],
            'email' => 'required|string|email|max:255|unique:hospitals',
            'password' => 'required|string|min:8|confirmed',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'position' => 'required|in:Medtech,Accounting',
            'terms' => 'accepted',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $profilePicturePath = null;
            if ($request->hasFile('profile_picture')) {
                $profilePicturePath = $request->file('profile_picture')
                    ->store('profile-pictures', 'public');
            }

            $hospital = Hospital::create([
                'client_name' => $request->client_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'profile_picture' => $profilePicturePath,
                'position' => $request->position,
                'role' => 'client',
                'status' => 'active',
                'login_enabled' => true,
            ]);

            DB::commit();

            return redirect()->route('client.register.form')
                ->with('success', "Client account for {$request->client_name} created successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            
            return redirect()->back()
                ->with('error', 'Failed to create client account. Please try again.')
                ->withInput();
        }
    }

    /**
     * Show client profile with their machines
     */
    public function show(Hospital $hospital)
    {
        if (request()->ajax()) {
            // Get machines for this client location
            $machines = Machine::where('client_location', $hospital->client_name)
                ->with(['latestServiceRecord'])
                ->get();
                
            return view('client.profile-modal', compact('hospital', 'machines'))->render();
        }

        $machines = Machine::where('client_location', $hospital->client_name)
            ->with(['latestServiceRecord'])
            ->get();
            
        return view('client.profile-modal', compact('hospital', 'machines'));
    }

    /**
     * Get client data for editing
     */
    public function edit(Hospital $hospital)
    {
        return response()->json([
            'id' => $hospital->id,
            'client_name' => $hospital->client_name,
            'email' => $hospital->email,
            'position' => $hospital->position,
            'status' => $hospital->status,
            'login_enabled' => $hospital->login_enabled,
            'last_login_at' => $hospital->last_login_at ? $hospital->last_login_at->format('Y-m-d H:i:s') : null,
            'last_login_ip' => $hospital->last_login_ip,
            'profile_picture' => $hospital->profile_picture,
            'machines_count' => Machine::where('client_location', $hospital->client_name)->count(),
        ]);
    }

    /**
     * Update client information
     */
    public function update(Request $request, Hospital $hospital)
    {
        $validator = Validator::make($request->all(), [
            'client_name' => [
                'required',
                'string',
                'max:255',
                'unique:hospitals,client_name,' . $hospital->id,
                function ($attribute, $value, $fail) use ($hospital) {
                    // If changing client name, verify it exists in machines and isn't used elsewhere
                    if ($value !== $hospital->client_name) {
                        $exists = Machine::where('client_location', $value)->exists();
                        if (!$exists) {
                            $fail('The selected client location does not exist in the system.');
                        }
                        
                        $alreadyUsed = Hospital::where('client_name', $value)
                            ->where('id', '!=', $hospital->id)
                            ->exists();
                        if ($alreadyUsed) {
                            $fail('This client location already has an account.');
                        }
                    }
                },
            ],
            'email' => 'required|string|email|max:255|unique:hospitals,email,' . $hospital->id,
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'position' => 'required|in:Medtech,Accounting',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            if ($request->hasFile('profile_picture')) {
                if ($hospital->profile_picture) {
                    Storage::disk('public')->delete($hospital->profile_picture);
                }
                $hospital->profile_picture = $request->file('profile_picture')
                    ->store('profile-pictures', 'public');
            }

            $oldName = $hospital->client_name;
            $loginWasEnabled = $hospital->login_enabled;

            $hospital->update([
                'client_name' => $request->client_name,
                'email' => $request->email,
                'position' => $request->position,
                'status' => $request->status,
            ]);

            // If client name changed, update any references if needed
            if ($oldName !== $request->client_name) {
                // Log the change for audit purposes
                \Log::info("Client name changed from {$oldName} to {$request->client_name}", [
                    'hospital_id' => $hospital->id,
                    'user_id' => Auth::id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => 'Client updated successfully!',
                'client_name' => $hospital->client_name
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'error' => 'Failed to update client. Please try again.'
            ], 500);
        }
    }

    /**
     * Toggle login access
     */
    public function toggleLoginAccess(Hospital $hospital)
    {
        try {
            $hospital->login_enabled = !$hospital->login_enabled;
            $hospital->save();

            if (!$hospital->login_enabled) {
                Cache::forget('hospital_session_' . $hospital->id);
                $hospital->update(['session_id' => null]);
            }

            $message = $hospital->login_enabled
                ? 'Login access enabled for ' . $hospital->client_name
                : 'Login access disabled for ' . $hospital->client_name;

            return response()->json(['success' => $message]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error updating login access'], 500);
        }
    }

    /**
     * Delete client
     */
    public function destroy(Hospital $hospital)
    {
        try {
            DB::beginTransaction();

            $clientName = $hospital->client_name;

            if ($hospital->profile_picture) {
                Storage::disk('public')->delete($hospital->profile_picture);
            }

            Cache::forget('hospital_session_' . $hospital->id);
            $hospital->delete();

            DB::commit();

            return redirect()->route('client.register.form')
                ->with('success', "Client account for {$clientName} deleted successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            
            return redirect()->route('client.register.form')
                ->with('error', 'Error deleting client account.');
        }
    }

    /**
     * Get available locations for dropdown (AJAX endpoint)
     */
    public function getAvailableLocations()
    {
        $locations = Machine::select('client_location')
            ->distinct()
            ->whereNotNull('client_location')
            ->whereNotIn('client_location', function($query) {
                $query->select('client_name')->from('hospitals');
            })
            ->orderBy('client_location')
            ->pluck('client_location');

        return response()->json($locations);
    }

    /**
     * Client landing page with filtered machines
     */
  public function landing(Request $request)
    {
        // Make sure user is authenticated with hospital guard
        if (!Auth::guard('hospital')->check()) {
            return redirect()->route('client.login');
        }
        
        $user = Auth::guard('hospital')->user();
        
        // SECURITY: Always filter by the authenticated user's client_name
        // This ensures they can only see machines from their location
        $query = Machine::where('client_location', $user->client_name)
            ->with(['latestServiceRecord']);
        
        // Apply status filter if provided
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // Apply PMS due filter
        if ($request->filled('pms_due')) {
            switch ($request->pms_due) {
                case 'Next 7 Days':
                    $query->whereBetween('next_service_date', [now(), now()->addDays(7)]);
                    break;
                case 'Next 30 Days':
                    $query->whereBetween('next_service_date', [now(), now()->addDays(30)]);
                    break;
                case 'Overdue':
                    $query->where('next_service_date', '<', now());
                    break;
            }
        }
        
        // Apply search if provided
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }
        
        // Get paginated results
        $machines = $query->paginate(12)->withQueryString();
        
        // Get statistics for this client only
        $stats = [
            'total' => Machine::where('client_location', $user->client_name)->count(),
            'operational' => Machine::where('client_location', $user->client_name)
                ->where('status', 'Operational')->count(),
            'maintenance' => Machine::where('client_location', $user->client_name)
                ->where('status', 'Maintenance')->count(),
            'overdue' => Machine::where('client_location', $user->client_name)
                ->where('next_service_date', '<', now())->count(),
        ];
        
        return view('client.landing', compact('machines', 'user', 'stats'));
    }

    public function showLoginForm()
    {
        // If client is already logged in, redirect to landing
        if (Auth::guard('hospital')->check()) {
            return redirect()->route('client.landing');
        }
        
        return view('clientauth.login');
    }

    /**
     * Handle client login
     */
   public function signin(Request $request)
{
    // Validate login request
    $validator = Validator::make($request->all(), [
        'email' => 'required|string|email',
        'password' => 'required|string',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput($request->except('password'));
    }

    // Rate limiting - prevent brute force
    $key = Str::lower($request->email) . '|' . $request->ip();
    
    if (RateLimiter::tooManyAttempts($key, 5)) {
        $seconds = RateLimiter::availableIn($key);
        
        return redirect()->back()
            ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
            ->with('login_attempts', RateLimiter::attempts($key));
    }

    try {
        // Find user by email with client role
        $user = Hospital::where('email', $request->email)
            ->where('role', 'client')
            ->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            // Record failed attempt
            RateLimiter::hit($key, 300);
            
            return redirect()->back()
                ->withErrors(['email' => 'The provided credentials do not match our records.'])
                ->with('login_attempts', RateLimiter::attempts($key))
                ->withInput($request->except('password'));
        }

        // Check if user is active
        if ($user->status !== 'active') {
            return redirect()->back()
                ->withErrors(['email' => 'Your account is not active. Please contact administrator.'])
                ->withInput($request->except('password'));
        }

        // Check if login is enabled
        if (!$user->login_enabled) {
            return redirect()->back()
                ->withErrors(['email' => 'Login access is disabled for this account.'])
                ->withInput($request->except('password'));
        }

        // Clear rate limiter on successful login
        RateLimiter::clear($key);

        // Perform login using hospital guard
        Auth::guard('hospital')->login($user, $request->filled('remember'));

        // Update user login information
        $user->last_login_at = now();
        $user->last_login_ip = $request->ip();
        
        // Make sure login_count column exists or remove this line
        if (in_array('login_count', $user->getFillable())) {
            $user->login_count = $user->login_count + 1;
        }
        
        $user->session_id = session()->getId();
        $user->save();

        // Regenerate session for security
        $request->session()->regenerate();

        // Redirect to client landing page - use intended() but with fallback
        $redirectTo = $request->session()->pull('url.intended', route('client.landing'));
        
        return redirect($redirectTo)
            ->with('success', 'Welcome back, ' . $user->client_name . '!');

    } catch (\Exception $e) {
        \Log::error('Login error: ' . $e->getMessage(), [
            'email' => $request->email,
            'ip' => $request->ip()
        ]);

        return redirect()->back()
            ->withErrors(['email' => 'An error occurred. Please try again.'])
            ->withInput($request->except('password'));
    }
}
public function getMachineDetails($id)
    {
        // SECURITY: Ensure user can only access their own machines
        if (!Auth::guard('hospital')->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = Auth::guard('hospital')->user();
        
        $machine = Machine::where('client_location', $user->client_name)
            ->with(['recentServiceRecords' => function($query) {
                $query->limit(5);
            }])
            ->findOrFail($id);
        
        return response()->json($machine);
    }

}