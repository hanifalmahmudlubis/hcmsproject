<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Overtime — docs/08 §3 (Tahap 1: stub 501). Scope lewat Policy di Tahap 6.
Route::get('/overtime-requests', NotImplementedController::class)->defaults('feature', 'overtime')->name('overtime-requests.index');
Route::post('/overtime-requests', NotImplementedController::class)->defaults('feature', 'overtime')->name('overtime-requests.store');
Route::get('/overtime-requests/{overtimeRequest}', NotImplementedController::class)->defaults('feature', 'overtime')->name('overtime-requests.show');
Route::post('/overtime-requests/{overtimeRequest}/cancel', NotImplementedController::class)->defaults('feature', 'overtime')->name('overtime-requests.cancel');
