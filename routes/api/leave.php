<?php

use App\Http\Controllers\Api\V1\LeaveController;
use Illuminate\Support\Facades\Route;

// Leave — docs/08 §3. Milik sendiri tanpa permission; ?scope=team lewat Employee::visibleTo; detail lewat Policy (404 di luar scope).
Route::controller(LeaveController::class)->group(function () {
    Route::get('/leave-types', 'types')->name('leave-types.index');
    Route::get('/leave-balances', 'balances')->name('leave-balances.index');
    Route::get('/leave-requests', 'index')->name('leave-requests.index');
    Route::post('/leave-requests', 'store')->name('leave-requests.store');
    Route::get('/leave-requests/{leaveRequest}', 'show')->whereUuid('leaveRequest')->name('leave-requests.show');
    Route::post('/leave-requests/{leaveRequest}/cancel', 'cancel')->whereUuid('leaveRequest')->name('leave-requests.cancel');
});
