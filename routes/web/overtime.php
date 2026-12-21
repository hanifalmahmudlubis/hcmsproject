<?php

use App\Http\Controllers\Web\OvertimeRequestController;
use Illuminate\Support\Facades\Route;

// Lembur (docs/10 §2). Halaman milik sendiri tanpa permission; detail lewat Policy (404 di luar scope).
Route::controller(OvertimeRequestController::class)->group(function () {
    Route::get('/overtime-requests', 'index')->name('overtime-requests.index');
    Route::get('/overtime-requests/create', 'create')->name('overtime-requests.create');
    Route::post('/overtime-requests', 'store')->name('overtime-requests.store');
    Route::get('/overtime-requests/{overtimeRequest}', 'show')->whereUuid('overtimeRequest')->name('overtime-requests.show');
    Route::post('/overtime-requests/{overtimeRequest}/cancel', 'cancel')->whereUuid('overtimeRequest')->name('overtime-requests.cancel');
});
