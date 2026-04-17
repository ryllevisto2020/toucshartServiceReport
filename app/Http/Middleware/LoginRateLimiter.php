<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginRateLimiter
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
        if ($request->isMethod('post') && $request->routeIs('unified.login.submit')) {
            $key = $this->throttleKey($request);
            
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $seconds = RateLimiter::availableIn($key);
                
                return back()
                    ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
                    ->with('login_attempts', RateLimiter::attempts($key));
            }
            
            RateLimiter::hit($key, 900); // 15 minutes
        }
        
        return $next($request);
    }

    /**
     * Get the throttle key for the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function throttleKey(Request $request)
    {
        return Str::lower($request->input('email')) . '|' . $request->ip();
    }
}