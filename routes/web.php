<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

// Halaman karir publik (tanpa login) — kerangka Tahap 1, diisi di Tahap 12.
Route::view('/careers', 'careers.stub')->name('careers.index');
Route::view('/careers/{jobPosting}', 'careers.stub')->name('careers.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');

    // Route per modul: satu file per modul di routes/web/*.php (lihat docs/17 Tahap 1).
    foreach (glob(__DIR__.'/web/*.php') ?: [] as $moduleRoutes) {
        require $moduleRoutes;
    }
});
