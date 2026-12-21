<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CareersController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:two-factor')->name('two-factor.verify');
});

// Halaman karir publik (tanpa login). Apply dibatasi 5/jam per IP (limiter public-apply).
Route::get('/careers', [CareersController::class, 'index'])->name('careers.index');
Route::get('/careers/{jobPosting}', [CareersController::class, 'show'])->whereUuid('jobPosting')->name('careers.show');
Route::post('/careers/{jobPosting}/apply', [CareersController::class, 'apply'])->whereUuid('jobPosting')->middleware('throttle:public-apply')->name('careers.apply');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:two-factor')->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');

    // Route per modul: satu file per modul di routes/web/*.php (lihat docs/17 Tahap 1).
    foreach (glob(__DIR__.'/web/*.php') ?: [] as $moduleRoutes) {
        require $moduleRoutes;
    }
});
