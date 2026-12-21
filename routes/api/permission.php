<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Permission — docs/08 §3 (Tahap 1: stub 501). Scope lewat Policy di Tahap 5.
Route::get('/permission-requests', NotImplementedController::class)->defaults('feature', 'permission')->name('permission-requests.index');
Route::post('/permission-requests', NotImplementedController::class)->defaults('feature', 'permission')->name('permission-requests.store');
Route::get('/permission-requests/{permissionRequest}', NotImplementedController::class)->defaults('feature', 'permission')->name('permission-requests.show');
Route::post('/permission-requests/{permissionRequest}/cancel', NotImplementedController::class)->defaults('feature', 'permission')->name('permission-requests.cancel');
