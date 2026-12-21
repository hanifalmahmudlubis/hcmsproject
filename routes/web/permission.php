<?php

use App\Http\Controllers\Web\PermissionRequestController;
use Illuminate\Support\Facades\Route;

// Izin (docs/10 §2). Halaman milik sendiri tanpa permission; detail lewat Policy (404 di luar scope).
Route::controller(PermissionRequestController::class)->group(function () {
    Route::get('/permission-requests', 'index')->name('permission-requests.index');
    Route::get('/permission-requests/create', 'create')->name('permission-requests.create');
    Route::post('/permission-requests', 'store')->name('permission-requests.store');
    Route::get('/permission-requests/{permissionRequest}', 'show')->whereUuid('permissionRequest')->name('permission-requests.show');
    Route::post('/permission-requests/{permissionRequest}/cancel', 'cancel')->whereUuid('permissionRequest')->name('permission-requests.cancel');
});
