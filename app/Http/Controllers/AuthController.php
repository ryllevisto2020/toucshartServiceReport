<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Hospital;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    /**
     * Maximum login attempts before throttling
     */
    const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Lockout duration in minutes
     */
    const LOCKOUT_DURATION = 15;

    /**
     * Show unified login form
     */
    public function showLoginForm()
    {
        // If already authenticated via web guard
        if (Auth::check()) {
            return redirect()->intended($this->getRedirectPath(Auth::user()));
        }
        
        // If already authenticated via hospital guard
        if (Auth::guard('hospital')->check()) {
            return redirect()->intended($this->getRedirectPath(Auth::guard('hospital')->user()));
        }
        
        return view('auth.login');
    }

    /**
     * Handle unified login
     */
    public function login(Request $request)
{
    // Validate input - make remember field optional and convert to boolean
    $validator = Validator::make($request->all(), [
        'email' => 'required|string|email|max:255',
        'password' => 'required|string',
        'remember' => 'nullable|boolean', // Changed from 'required' to 'nullable|boolean'
    ]);

    if ($validator->fails()) {
        return $this->sendFailedLoginResponse($request, $validator->errors()->first());
    }

    // Apply rate limiting
    $key = $this->throttleKey($request);
    
    if ($this->hasTooManyLoginAttempts($key)) {
        return $this->sendLockoutResponse($key);
    }

    // Attempt to find user in both tables
    $user = $this->findUserByEmail($request->email);
    
    if (!$user) {
        $this->incrementLoginAttempts($key);
        return $this->sendFailedLoginResponse($request, 'The provided credentials do not match our records.');
    }

    // Check if account is locked
    if ($this->isAccountLocked($user)) {
        return $this->sendLockedAccountResponse($user);
    }

    // Verify password
    if (!Hash::check($request->password, $user->password)) {
        $this->handleFailedLogin($user, $key);
        return $this->sendFailedLoginResponse($request, 'The provided credentials do not match our records.');
    }

    // Check if login is enabled
    if (!$user->login_enabled) {
        return $this->sendFailedLoginResponse($request, 'Your account login is currently disabled. Please contact administrator.');
    }

    // Check account status
    if ($user->status !== 'active') {
        return $this->sendFailedLoginResponse($request, 'Your account is not active. Please contact administrator.');
    }

    // Clear rate limiter on successful login
    RateLimiter::clear($key);

    // Determine user type for logic (without saving to database)
    $isClient = $user instanceof Hospital;
    $guard = $isClient ? 'hospital' : 'web';
    
    // Get remember value - default to false if not present
    $remember = $request->has('remember') ? filter_var($request->remember, FILTER_VALIDATE_BOOLEAN) : false;
    
    // Perform login
    Auth::guard($guard)->login($user, $remember);

    // Regenerate session ONCE for security
    // $request->session()->regenerate();

    // Get the session ID AFTER the single regeneration
    $newSessionId = session()->getId();

    // Update login information
    $updateData = [
        'last_login_at' => Carbon::now(),
        'last_login_ip' => $request->ip(),
        'session_id' => $newSessionId,
        'login_count' => ($user->login_count ?? 0) + 1,
    ];
    $user->update($updateData);

    // Store session in cache
    // $sessionLifetime = config('session.lifetime', 120);
    // $cacheKey = $isClient ? 'client_session_' . $user->id : 'employee_session_' . $user->id;
    // Cache::put($cacheKey, $newSessionId, now()->addMinutes($sessionLifetime));

    // Reset failed login attempts
    if (!$isClient && property_exists($user, 'failed_login_attempts') && $user->failed_login_attempts > 0) {
        $user->update(['failed_login_attempts' => 0]);
    }

    return redirect()->intended($this->getRedirectPath($user))
        ->with('success', $this->getWelcomeMessage($user));
}

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        $guard = 'web';
        $isClient = false;
        
        if (!$user) {
            $user = Auth::guard('hospital')->user();
            $guard = 'hospital';
            $isClient = true;
        }

        if ($user) {
            // Clear session cache
            // $cacheKey = $isClient ? 'client_session_' . $user->id : 'employee_session_' . $user->id;
            // Cache::forget($cacheKey);
            
            // Update user's session_id
            $user->update(['session_id' => null]);
        }

        Auth::guard($guard)->logout();
        
        // $request->session()->invalidate();
        // $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Find user by email across both tables
     */
    private function findUserByEmail($email)
    {
        // Try to find in users table first
        $user = User::where('email', $email)->first();
        
        if ($user) {
            return $user; // Return the model directly, no virtual property
        }
        
        // Try hospitals table
        $hospital = Hospital::where('email', $email)->first();
        
        if ($hospital) {
            return $hospital; // Return the model directly, no virtual property
        }
        
        return null;
    }

    /**
     * Get redirect path based on user type
     */
    private function getRedirectPath($user)
    {
        if ($user instanceof Hospital) {
            return route('client.landing');
        }
        
        // Check if user is admin
        if (isset($user->role) && $user->role === 'admin') {
            return route('dashboard');
        }
        
        return route('dashboard');
    }

    /**
     * Get welcome message
     */
    private function getWelcomeMessage($user)
    {
        if ($user instanceof Hospital) {
            return "Welcome back, {$user->client_name}!";
        }
        return "Welcome back, {$user->first_name}!";
    }

    /**
     * Check if account is locked
     */
    private function isAccountLocked($user)
    {
        // Only check for User model (Hospitals don't have lockout fields)
        if ($user instanceof User) {
            if (property_exists($user, 'lockout_until') && $user->lockout_until) {
                if (now()->lt($user->lockout_until)) {
                    return true;
                }
                
                // Clear expired lockout if fields exist
                if (property_exists($user, 'failed_login_attempts')) {
                    $user->update([
                        'lockout_until' => null,
                        'failed_login_attempts' => 0
                    ]);
                }
            }
        }
        
        return false;
    }

    /**
     * Handle failed login
     */
    private function handleFailedLogin($user, $key)
    {
        // Only increment for User model (Hospitals don't have failed_login_attempts)
        if ($user instanceof User && property_exists($user, 'failed_login_attempts')) {
            $user->increment('failed_login_attempts');
            
            // Check if should lock account
            if ($user->failed_login_attempts >= self::MAX_LOGIN_ATTEMPTS) {
                $user->update([
                    'lockout_until' => now()->addMinutes(self::LOCKOUT_DURATION)
                ]);
            }
        }

        $this->incrementLoginAttempts($key);
    }

    /**
     * Rate limiting methods
     */
    private function throttleKey(Request $request)
    {
        return Str::lower($request->email) . '|' . $request->ip();
    }

    private function hasTooManyLoginAttempts($key)
    {
        return RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS);
    }

    private function incrementLoginAttempts($key)
    {
        RateLimiter::hit($key, self::LOCKOUT_DURATION * 60);
    }

    private function sendLockoutResponse($key)
    {
        $seconds = RateLimiter::availableIn($key);
        
        return back()->withErrors([
            'email' => "Too many login attempts. Please try again in {$seconds} seconds."
        ])->with('login_attempts', RateLimiter::attempts($key));
    }

    private function sendFailedLoginResponse(Request $request, $message)
    {
        return back()
            ->withErrors(['email' => $message])
            ->withInput($request->only('email', 'remember'));
    }

    private function sendLockedAccountResponse($user)
    {
        $minutes = now()->diffInMinutes($user->lockout_until);
        
        return back()->withErrors([
            'email' => "Your account is locked. Please try again in {$minutes} minutes or contact administrator."
        ]);
    }

    /**
     * ========================================================================
     * YOUR EXISTING METHODS (KEEP THEM ALL)
     * ========================================================================
     */

    public function showRegistrationForm(Request $request)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized access');
        }

        $query = User::query();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $users = $query->latest()->paginate(10)->withQueryString();
        return view('auth.register', compact('users'));
    }

    public function register(Request $request)
{
    if (!Auth::check() || Auth::user()->role !== 'admin') {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
    
    $validator = Validator::make($request->all(), [
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'phone' => 'nullable|string|max:20',
        'password' => 'required|string|min:8|confirmed',
        'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        'signature' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Add this line
        'viber_number' => 'nullable|string|max:20',
        'social_media' => 'nullable|string|max:255',
        'position' => 'nullable|string|max:255',
        'department' => 'nullable|string|max:255',
        'terms' => 'accepted',
    ]);

    if ($validator->fails()) {
        return redirect()->back()->withErrors($validator)->withInput();
    }

    $profilePicturePath = null;
    if ($request->hasFile('profile_picture')) {
        $profilePicturePath = $request->file('profile_picture')->store('profile-pictures', 'public');
    }

    $signaturePath = null;
    if ($request->hasFile('signature')) {
        $signaturePath = $request->file('signature')->store('signatures', 'public');
    }

    $user = User::create([
        'first_name' => $request->first_name,
        'last_name' => $request->last_name,
        'email' => $request->email,
        'phone' => $request->phone,
        'password' => Hash::make($request->password),
        'role' => 'employee',
        'profile_picture' => $profilePicturePath,
        'signature' => $signaturePath, // Add this line
        'viber_number' => $request->viber_number,
        'social_media' => $request->social_media,
        'position' => $request->position,
        'department' => $request->department,
        'status' => 'active',
        'login_enabled' => true,
    ]);

    return redirect()->route('register.form')->with('success', 'Employee added successfully!');
}

    public function show(User $user)
    {
        if (request()->ajax()) {
            return view('auth.profile-modal', compact('user'))->render();
        }
        
        return view('auth.profile-modal', compact('user'));
    }

    public function edit(User $user)
    {
        return response()->json([
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'viber_number' => $user->viber_number,
            'social_media' => $user->social_media,
            'position' => $user->position,
            'department' => $user->department,
            'status' => $user->status,
            'login_enabled' => $user->login_enabled,
            'signature' => $user->signature,
            'profile_picture' => $user->profile_picture,
            'signature' => $user->signature,
            'last_login_at' => $user->last_login_at,
            'last_login_ip' => $user->last_login_ip,
        ]);
    }

    public function update(Request $request, User $user)
{
    $validator = Validator::make($request->all(), [
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        'phone' => 'nullable|string|max:20',
        'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        'signature' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Add this line
        'viber_number' => 'nullable|string|max:20',
        'social_media' => 'nullable|string|max:255',
        'position' => 'nullable|string|max:255',
        'department' => 'nullable|string|max:255',
        'status' => 'required|in:active,on_leave,inactive',
        'login_enabled' => 'boolean',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    // Handle profile picture
    if ($request->hasFile('profile_picture')) {
        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
        }
        $user->profile_picture = $request->file('profile_picture')->store('profile-pictures', 'public');
    }

    // Handle signature
    if ($request->hasFile('signature')) {
        if ($user->signature) {
            Storage::disk('public')->delete($user->signature);
        }
        $user->signature = $request->file('signature')->store('signatures', 'public');
    }

    $loginWasEnabled = $user->login_enabled;
    
    $user->update([
        'first_name' => $request->first_name,
        'last_name' => $request->last_name,
        'email' => $request->email,
        'phone' => $request->phone,
        'viber_number' => $request->viber_number,
        'social_media' => $request->social_media,
        'position' => $request->position,
        'department' => $request->department,
        'status' => $request->status,
        'login_enabled' => $request->has('login_enabled') ? $request->login_enabled : $user->login_enabled,
    ]);
    
    if ($loginWasEnabled && !$user->login_enabled) {
        // Cache::forget('employee_session_' . $user->id);
        $user->update(['session_id' => null]);
    }

    return redirect()->back()->with('swal_success', 'Employee updated successfully!');
}

    public function toggleLoginAccess(User $user)
    {
        try {
            $user->login_enabled = !$user->login_enabled;
            $user->save();
            
            if (!$user->login_enabled) {
                // Cache::forget('employee_session_' . $user->id); // was user_session_
                $user->update(['session_id' => null]);
            }
            
            $message = $user->login_enabled 
                ? 'Login access enabled for employee' 
                : 'Login access disabled for employee';
                
            return response()->json(['success' => $message]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error updating login access'], 500);
        }
    }

   public function forceLogout(User $user)
    {
        try {
            // Cache::forget('employee_session_' . $user->id); // was user_session_
            $user->update(['session_id' => null]);
            
            return response()->json(['success' => 'User has been forcefully logged out']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error forcing logout'], 500);
        }
    }

    public function toggleLeave(User $user)
    {
        try {
            $newStatus = $user->status === 'on_leave' ? 'active' : 'on_leave';
            $user->status = $newStatus;
            $user->save();

            $message = $newStatus === 'on_leave' 
                ? 'Employee marked as on leave' 
                : 'Employee marked as active';

            return redirect()->route('register.form')->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->route('register.form')->with('error', 'Error updating employee status.');
        }
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('register.form')->with('error', 'You cannot delete your own account!');
        }

        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
        }

        // Cache::forget('employee_session_' . $user->id);
        $user->delete();

        return redirect()->route('register.form')->with('success', 'Employee deleted successfully!');
    }
}