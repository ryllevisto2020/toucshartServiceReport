<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\ClientAuthController;
use App\Http\Controllers\ServiceReportController;
use App\Http\Controllers\ClientServiceController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;




/*
|--------------------------------------------------------------------------
| Public Routes (No Authentication Required)
|--------------------------------------------------------------------------
*/
Route::get('/debug-session', function() {
    return response()->json([
        'session_id'        => session()->getId(),
        'session_driver'    => config('session.driver'),
        'session_secure'    => config('session.secure'),
        'session_domain'    => config('session.domain'),
        'session_same_site' => config('session.same_site'),
        'is_https'          => request()->isSecure(),
        'https_env'         => $_SERVER['HTTPS'] ?? 'not set',
        'forwarded_proto'   => request()->header('X-Forwarded-Proto') ?? 'not set',
        'trust_proxies'     => config('trustedproxy.proxies') ?? 'not set',
        'cache_prefix'      => config('cache.prefix'),
        'app_url'           => config('app.url'),
        'auth_web'          => auth()->check() ? auth()->user()->email : 'not logged in',
        'auth_hospital'     => auth('hospital')->check() ? auth('hospital')->user()->email : 'not logged in',
        'cache_driver'      => config('cache.default'),
    ]);
})->middleware('web');

Route::get('/system-repair/{key}', function ($key) {

    // SECRET KEY (CHANGE THIS)
    $secret = 'TME!@2026';

    if ($key !== $secret) {
        abort(403, 'Unauthorized');
    }

    $results = [];

    try {

        Artisan::call('optimize:clear');
        $results[] = "Optimize cache cleared";

        Artisan::call('config:clear');
        $results[] = "Config cache cleared";

        Artisan::call('cache:clear');
        $results[] = "Application cache cleared";

        Artisan::call('route:clear');
        $results[] = "Route cache cleared";

        Artisan::call('view:clear');
        $results[] = "View cache cleared";

        Artisan::call('event:clear');
        $results[] = "Event cache cleared";

        // regenerate config cache (optional)
        Artisan::call('config:cache');
        $results[] = "Config cache rebuilt";

        return response()->json([
            "status" => "success",
            "message" => "Laravel system repair completed",
            "actions" => $results
        ]);

    } catch (\Exception $e) {

        return response()->json([
            "status" => "error",
            "message" => $e->getMessage()
        ], 500);
    }

});

Route::redirect('/', '/login');

Route::get('/auto-sync', function () {
    $source = storage_path('app/public');
    $destination = public_path('storage');

    if (File::exists($source)) {
        File::ensureDirectoryExists($destination);
        File::copyDirectory($source, $destination);

        return response('✅ Synced successfully at ' . now(), 200);
    } else {
        return response('⚠️ Source folder missing.', 404);
    }
});



/*
|--------------------------------------------------------------------------
| Authentication Routes (Login/Logout - Public but with rate limiting)
|--------------------------------------------------------------------------
*/



Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Protected Routes (Require Authentication)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:hospital', 'single.session'])->prefix('client')->name('client.')->group(function () {
    Route::get('/', [ClientAuthController::class, 'landing'])->name('landing');
    Route::get('/machines', [ClientAuthController::class, 'getMachines'])->name('machines');
    Route::get('/machines/{id}', [ClientAuthController::class, 'getMachineDetails'])->name('machine.details');

     Route::get('/service-history', [ClientServiceController::class, 'history'])->name('service.history');
    Route::get('/service-report/{id}/details', [ClientServiceController::class, 'details'])->name('service.details');
    Route::get('/service-report/{id}/print', [ClientServiceController::class, 'printServiceReport'])->name('service.print');
    Route::get('/service-report/print', [ClientServiceController::class, 'printReports'])->name('service.print.all');
    Route::get('/service-report/export', [ClientServiceController::class, 'exportReports'])->name('service.export');
});


Route::middleware(['auth', 'single.session'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', function () {
        return redirect()->route('dashboard');
    })->name('home');



    /*
    |--------------------------------------------------------------------------
    | User Management Routes (Admin Only)
    |--------------------------------------------------------------------------
    */
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register.form');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    
    Route::get('/users/{user}', [AuthController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [AuthController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AuthController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AuthController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle-leave', [AuthController::class, 'toggleLeave'])->name('users.toggle-leave');
    Route::post('/users/{user}/toggle-login-access', [AuthController::class, 'toggleLoginAccess'])->name('users.toggle-login-access');
    Route::post('/users/{user}/force-logout', [AuthController::class, 'forceLogout'])->name('users.force-logout');
    
    Route::get('/clients', [ClientAuthController::class, 'showRegistrationForm'])->name('client.register.form');
    Route::post('/clients', [ClientAuthController::class, 'register'])->name('client.register.submit');
    Route::get('/clients/{hospital}', [ClientAuthController::class, 'show'])->name('client.show');
    Route::get('/clients/{hospital}/edit', [ClientAuthController::class, 'edit'])->name('client.edit');
    Route::put('/clients/{hospital}', [ClientAuthController::class, 'update'])->name('client.update');
    Route::delete('/clients/{hospital}', [ClientAuthController::class, 'destroy'])->name('client.users.destroy');
    Route::post('/clients/{hospital}/toggle-login-access', [ClientAuthController::class, 'toggleLoginAccess'])->name('client.toggle-login-access');
    Route::get('/clients/available-locations', [ClientAuthController::class, 'getAvailableLocations'])->name('client.available-locations');
    
   


    

    /*
    |--------------------------------------------------------------------------
    | Machine Routes
    |--------------------------------------------------------------------------
    */
    Route::get('/machine', [MachineController::class, 'index'])->name('machines.index');
    Route::post('/machine', [MachineController::class, 'store'])->name('machines.store');
    Route::get('/machine/{machine}/details', [MachineController::class, 'getMachineDetails'])->name('machines.details');
    Route::get('/machine/{machine}/edit', [MachineController::class, 'edit'])->name('machines.edit');
    Route::put('/machine/{machine}', [MachineController::class, 'update'])->name('machines.update');
    Route::delete('/machine/{machine}', [MachineController::class, 'destroy'])->name('machines.destroy');

    /*
    |--------------------------------------------------------------------------
    | Service Report Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('service-report')->name('service.')->group(function () {
        Route::get('/', [ServiceReportController::class, 'service'])->name('report');
        Route::post('/{machine}/complete', [ServiceReportController::class, 'completeService'])->name('complete');
        Route::get('/{machine}/history', [ServiceReportController::class, 'getServiceHistory'])->name('history');
        Route::get('/{machine}/last-record', [ServiceReportController::class, 'getLastServiceRecord'])->name('last.record');
        Route::get('/{id}/details', [ServiceReportController::class, 'details'])->name('details');
        Route::get('/{id}/show', [ServiceReportController::class, 'show'])->name('show');
        Route::delete('/{id}/delete', [ServiceReportController::class, 'destroy'])->name('delete');
        Route::post('/upload-images', [ServiceReportController::class, 'uploadImages'])->name('upload.images');
        Route::delete('/images/delete', [ServiceReportController::class, 'deleteImage'])->name('delete.image');
        Route::get('/{id}/edit', [ServiceReportController::class, 'edit'])->name('edit');
        Route::post('/{id}/update', [ServiceReportController::class, 'update'])->name('update');
        Route::get('/print', [ServiceReportController::class, 'printReports'])->name('print');
        Route::get('/{serviceRecord}/print', [ServiceReportController::class, 'printServiceReport'])->name('print.single');
        Route::get('/export', [ServiceReportController::class, 'exportReports'])->name('export');
        Route::get('/{serviceRecord}/download', [ServiceReportController::class, 'downloadServiceReport'])->name('download');
    });
        Route::post('/service-report/upload-image', [ServiceReportController::class, 'uploadImage']);
        Route::post('/service-report/upload-base64-image', [ServiceReportController::class, 'uploadBase64Image'])
    ->name('service.upload.base64');

    Route::get('/pms-machine', [ServiceReportController::class, 'pms'])->name('machine.report');
        Route::get('/api/machines/all', [MachineController::class, 'getAllMachines']);
    /*
    |--------------------------------------------------------------------------
    | Issue Routes
    |--------------------------------------------------------------------------
    */
    Route::get('reported-issues', [IssueController::class, 'index'])->name('issues.index');
    Route::post('/issues', [IssueController::class, 'store'])->name('issues.store');
    Route::get('/issues/{id}', [IssueController::class, 'show'])->name('issues.show');
    Route::post('/issues/acknowledge', [IssueController::class, 'acknowledge'])->name('issues.acknowledge');
    Route::post('/issues/resolve', [IssueController::class, 'resolve'])->name('issues.resolve');
    Route::put('/issues/{id}', [IssueController::class, 'update'])->name('issues.update');
    Route::delete('/issues/{id}', [IssueController::class, 'destroy'])->name('issues.destroy');

 
});