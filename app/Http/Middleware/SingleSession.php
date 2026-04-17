<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SingleSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
   public function handle(Request $request, Closure $next)
    {
        $isClient = false;
        $user = null;
        $guard = null;

        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            $guard = 'web';
            $isClient = false;
        } elseif (Auth::guard('hospital')->check()) {
            $user = Auth::guard('hospital')->user();
            $guard = 'hospital';
            $isClient = true;
        }

        if (!$user) {
            return $next($request);
        }

        $cacheKey = $isClient ? 'client_session_' . $user->id : 'employee_session_' . $user->id;
        $currentSessionId = session()->getId();

        // Check if login is enabled
        if (!$user->login_enabled) {
            return $this->forceLogout($request, $guard, 'Your account login has been disabled.');
        }

        // Check account status
        if ($user->status !== 'active') {
            return $this->forceLogout($request, $guard, 'Your account is not active.');
        }

        // Get stored session from cache
        $storedSessionId = Cache::get($cacheKey);

        // If no stored session, this is the first request - store it
        if (!$storedSessionId) {
            Cache::put($cacheKey, $currentSessionId, now()->addMinutes(config('session.lifetime', 120)));
            
            // Update user's session_id in database if it's different
            if ($user->session_id !== $currentSessionId) {
                $user->update(['session_id' => $currentSessionId]);
            }
            
            return $next($request);
        }

        // If stored session doesn't match current session
        if ($storedSessionId !== $currentSessionId) {
            // Check if this is the same user but with a different session (possible if cache expired)
            // We'll check the database session_id as a backup
            if ($user->session_id === $currentSessionId) {
                // Cache is out of sync, update it
                Cache::put($cacheKey, $currentSessionId, now()->addMinutes(config('session.lifetime', 120)));
                return $next($request);
            }
            
            // Different session detected - log it for debugging
            Log::info('Multiple session detected', [
                'user_id' => $user->id,
                'user_type' => $isClient ? 'client' : 'employee',
                'stored_session' => $storedSessionId,
                'current_session' => $currentSessionId,
                'db_session' => $user->session_id,
                'ip' => $request->ip()
            ]);
            
            return $this->forceLogout($request, $guard, 'You have been logged out because another session was detected.');
        }

        // Update cache expiry on each request
        Cache::put($cacheKey, $currentSessionId, now()->addMinutes(config('session.lifetime', 120)));

        return $next($request);
    }

    /**
     * Force logout user
     */
    private function forceLogout(Request $request, $guard, $message)
    {
        $user = Auth::user() ?? Auth::guard('hospital')->user();
        
        if ($user) {
            $isClient = $guard === 'hospital';
            $cacheKey = $isClient ? 'client_session_' . $user->id : 'employee_session_' . $user->id;
            
            // Clear cache
            Cache::forget($cacheKey);
            
            // Clear session_id in database
            $user->update(['session_id' => null]);
        }

        // Logout from the specific guard
        Auth::guard($guard)->logout();
        
        // Invalidate session
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}