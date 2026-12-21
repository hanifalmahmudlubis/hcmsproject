<?php

use App\Http\Controllers\Api\V1\BusinessTripController as ReceiptController;
use App\Http\Controllers\Web\BusinessTripController;
use App\Http\Controllers\Web\BusinessTripReportController;
use Illuminate\Support\Facades\Route;

// Perjalanan dinas (docs/10 §2). Halaman milik sendiri tanpa permission; detail lewat Policy (404 di luar scope). Laporan: business_trip.view.
Route::get('/business-trips/report', [BusinessTripReportController::class, 'index'])->middleware('can:business_trip.view')->name('business-trips.report');
Route::get('/business-trips/report/export', [BusinessTripReportController::class, 'export'])->middleware('can:business_trip.view')->name('business-trips.report.export');

Route::controller(BusinessTripController::class)->group(function () {
    Route::get('/business-trips', 'index')->name('business-trips.index');
    Route::get('/business-trips/create', 'create')->name('business-trips.create');
    Route::post('/business-trips', 'store')->name('business-trips.store');
    Route::get('/business-trips/{businessTrip}', 'show')->whereUuid('businessTrip')->name('business-trips.show');
    Route::get('/business-trips/{businessTrip}/edit', 'edit')->whereUuid('businessTrip')->name('business-trips.edit');
    Route::patch('/business-trips/{businessTrip}', 'update')->whereUuid('businessTrip')->name('business-trips.update');
    Route::post('/business-trips/{businessTrip}/submit', 'submit')->whereUuid('businessTrip')->name('business-trips.submit');
    Route::get('/business-trips/{businessTrip}/realization', 'realizationForm')->whereUuid('businessTrip')->name('business-trips.realization');
    Route::post('/business-trips/{businessTrip}/realization', 'realization')->whereUuid('businessTrip')->name('business-trips.realization.store');
    Route::post('/business-trips/{businessTrip}/cancel', 'cancel')->whereUuid('businessTrip')->name('business-trips.cancel');
});
Route::get('/business-trips/{businessTrip}/receipts/{category}', [ReceiptController::class, 'receipt'])->whereUuid('businessTrip')->name('business-trips.receipt');
