<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Sistem — docs/08 §2 & Tahap 1 (stub 501).
Route::post('/integration-tokens', NotImplementedController::class)->defaults('feature', 'system')->middleware('can:system.configure')->name('integration-tokens.store');
Route::get('/audit-logs', NotImplementedController::class)->defaults('feature', 'system')->middleware('can:audit.view')->name('audit-logs.index');
