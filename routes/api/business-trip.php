<?php

use App\Http\Controllers\Api\V1\BusinessTripController;
use Illuminate\Support\Facades\Route;

// Perjalanan dinas — docs/08. Milik sendiri tanpa permission; ?scope=team lewat Employee::visibleTo; detail lewat Policy (404 di luar scope).
Route::controller(BusinessTripController::class)->group(function () {
    Route::get('/business-trips', 'index')->name('business-trips.index');
    Route::post('/business-trips', 'store')->name('business-trips.store');
    Route::get('/business-trips/{businessTrip}', 'show')->whereUuid('businessTrip')->name('business-trips.show');
    Route::patch('/business-trips/{businessTrip}', 'update')->whereUuid('businessTrip')->name('business-trips.update');
    Route::post('/business-trips/{businessTrip}/submit', 'submit')->whereUuid('businessTrip')->name('business-trips.submit');
    Route::post('/business-trips/{businessTrip}/realization', 'realization')->whereUuid('businessTrip')->name('business-trips.realization');
    Route::post('/business-trips/{businessTrip}/cancel', 'cancel')->whereUuid('businessTrip')->name('business-trips.cancel');
    Route::get('/business-trips/{businessTrip}/receipts/{category}', 'receipt')->whereUuid('businessTrip')->name('business-trips.receipt');
});
