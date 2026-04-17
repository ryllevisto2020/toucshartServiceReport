<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // ✅ FIX: Trust GoDaddy's reverse proxy (fixes HTTPS detection after SSL upgrade)
        $middleware->trustProxies(at: '*');

        // ✅ FIX: Trust your domain as a valid host
        $middleware->trustHosts(at: ['touchstar-enterprises-clients.com']);

        // Register aliases for custom middleware
        $middleware->alias([
            'single.session' => \App\Http\Middleware\SingleSession::class,
        ]);
        
        $middleware->validateCsrfTokens([
            '/machine','/login',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle authentication exceptions
        $exceptions->render(function (Illuminate\Auth\AuthenticationException $e, Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login')->with('error', 'Please login to access this page.');
        });
        
        // Handle throttle exceptions
        $exceptions->render(function (Illuminate\Http\Exceptions\ThrottleRequestsException $e, Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Too many login attempts. Please try again later.',
                    'retry_after' => $e->getHeaders()['Retry-After'] ?? 60,
                ], 429);
            }
            return redirect()->route('login')
                ->with('error', 'Too many login attempts. Please try again in a few minutes.');
        });
    })->create();