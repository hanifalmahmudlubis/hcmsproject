<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Leave — docs/08 §3 (Tahap 1: stub 501). Milik sendiri/tim: scope lewat Policy di Tahap 5.
Route::get('/leave-types', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-types.index');
Route::get('/leave-balances', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-balances.index');
Route::get('/leave-requests', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-requests.index');
Route::post('/leave-requests', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-requests.store');
Route::get('/leave-requests/{leaveRequest}', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-requests.show');
Route::post('/leave-requests/{leaveRequest}/cancel', NotImplementedController::class)->defaults('feature', 'leave')->name('leave-requests.cancel');
