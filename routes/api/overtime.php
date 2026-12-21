<?php

use App\Http\Controllers\Api\V1\OvertimeRequestController;
use Illuminate\Support\Facades\Route;

// Overtime — docs/08 §3. Milik sendiri tanpa permission; ?scope=team lewat Employee::visibleTo; detail lewat Policy (404 di luar scope).
Route::controller(OvertimeRequestController::class)->group(function () {
    Route::get('/overtime-requests', 'index')->name('overtime-requests.index');
    Route::post('/overtime-requests', 'store')->name('overtime-requests.store');
    Route::get('/overtime-requests/{overtimeRequest}', 'show')->whereUuid('overtimeRequest')->name('overtime-requests.show');
    Route::post('/overtime-requests/{overtimeRequest}/cancel', 'cancel')->whereUuid('overtimeRequest')->name('overtime-requests.cancel');
});
