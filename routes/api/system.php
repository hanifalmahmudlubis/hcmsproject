<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\IntegrationTokenController;
use Illuminate\Support\Facades\Route;

// Sistem — docs/08 §2.
Route::middleware('can:system.configure')->controller(IntegrationTokenController::class)->group(function () {
    Route::get('/integration-tokens', 'index')->name('integration-tokens.index');
    Route::post('/integration-tokens', 'store')->name('integration-tokens.store');
    Route::delete('/integration-tokens/{token}', 'destroy')->whereUuid('token')->name('integration-tokens.destroy');
});
Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit-logs.index');
