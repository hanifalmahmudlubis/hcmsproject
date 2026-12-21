<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Pengajuan dinas milik sendiri: tanpa permission (scope data di Policy).
Route::get('/business-trips', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.index');
Route::post('/business-trips', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.store');
Route::get('/business-trips/{businessTrip}', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.show');
Route::patch('/business-trips/{businessTrip}', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.update');
Route::post('/business-trips/{businessTrip}/submit', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.submit');
Route::post('/business-trips/{businessTrip}/realization', NotImplementedController::class)->defaults('feature', 'business_trip')->name('business-trips.realization');
