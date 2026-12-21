<?php

use App\Http\Controllers\Web\LeaveController;
use App\Http\Controllers\Web\LeaveTypeController;
use Illuminate\Support\Facades\Route;

// Cuti (docs/10 §2). Halaman milik sendiri tanpa permission; detail pengajuan lewat Policy (404 di luar scope).
Route::controller(LeaveController::class)->group(function () {
    Route::get('/leave-requests', 'index')->name('leave-requests.index');
    Route::get('/leave-requests/create', 'create')->name('leave-requests.create');
    Route::post('/leave-requests', 'store')->name('leave-requests.store');
    Route::get('/leave-requests/{leaveRequest}', 'show')->whereUuid('leaveRequest')->name('leave-requests.show');
    Route::post('/leave-requests/{leaveRequest}/cancel', 'cancel')->whereUuid('leaveRequest')->name('leave-requests.cancel');
    Route::get('/leave-requests/{leaveRequest}/attachment', 'attachment')->whereUuid('leaveRequest')->name('leave-requests.attachment');
    Route::get('/leave-balances', 'balances')->name('leave-balances.index');
    // Atasan & HR (FR-LV-10).
    Route::get('/leave-calendar', 'calendar')->middleware('can:leave.view')->name('leave-calendar.index');
});

// Master jenis cuti (HR).
Route::middleware('can:leave.manage')->controller(LeaveTypeController::class)->group(function () {
    Route::get('/leave-types', 'index')->name('leave-types.index');
    Route::post('/leave-types', 'store')->name('leave-types.store');
    Route::get('/leave-types/{leaveType}/edit', 'edit')->whereUuid('leaveType')->name('leave-types.edit');
    Route::patch('/leave-types/{leaveType}', 'update')->whereUuid('leaveType')->name('leave-types.update');
    Route::delete('/leave-types/{leaveType}', 'destroy')->whereUuid('leaveType')->name('leave-types.destroy');
});
