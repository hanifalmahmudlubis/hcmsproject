<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Prefix /api/v1 diatur di bootstrap/app.php. Nama route: api.v1.*
Route::name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    // Endpoint publik karir (tanpa token), docs/08 §4: apply dibatasi 5/jam per IP.
    Route::prefix('public/jobs')->name('public.jobs.')->middleware('throttle:api')->group(function () {
        Route::get('/', NotImplementedController::class)->defaults('feature', 'recruitment')->name('index');
        Route::get('/{jobPosting}', NotImplementedController::class)->defaults('feature', 'recruitment')->name('show');
        Route::post('/{jobPosting}/apply', NotImplementedController::class)->defaults('feature', 'recruitment')
            ->withoutMiddleware('throttle:api')->middleware('throttle:public-apply')->name('apply');
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        // Endpoint per modul: satu file per modul di routes/api/*.php.
        foreach (glob(__DIR__.'/api/*.php') ?: [] as $moduleRoutes) {
            require $moduleRoutes;
        }
    });
});
