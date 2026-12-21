<?php

use App\Http\Controllers\Api\V1\PermissionRequestController;
use Illuminate\Support\Facades\Route;

// Permission — docs/08 §3. Milik sendiri tanpa permission; ?scope=team lewat Employee::visibleTo; detail lewat Policy (404 di luar scope).
Route::controller(PermissionRequestController::class)->group(function () {
    Route::get('/permission-requests', 'index')->name('permission-requests.index');
    Route::post('/permission-requests', 'store')->name('permission-requests.store');
    Route::get('/permission-requests/{permissionRequest}', 'show')->whereUuid('permissionRequest')->name('permission-requests.show');
    Route::post('/permission-requests/{permissionRequest}/cancel', 'cancel')->whereUuid('permissionRequest')->name('permission-requests.cancel');
});
