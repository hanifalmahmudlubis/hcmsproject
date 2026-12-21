<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Pengajuan dinas milik sendiri: tanpa permission (scope data di Policy).
Route::get('/business-trips', StubPageController::class)->defaults('feature', 'business_trip')->defaults('title', 'Perjalanan Dinas')->name('business-trips.index');
Route::get('/business-trips/create', StubPageController::class)->defaults('feature', 'business_trip')->defaults('title', 'Ajukan Perjalanan Dinas')->name('business-trips.create');
Route::get('/business-trips/{businessTrip}', StubPageController::class)->defaults('feature', 'business_trip')->defaults('title', 'Detail Perjalanan Dinas')->name('business-trips.show');
Route::get('/business-trips/{businessTrip}/realization', StubPageController::class)->defaults('feature', 'business_trip')->defaults('title', 'Realisasi Perjalanan Dinas')->name('business-trips.realization');
