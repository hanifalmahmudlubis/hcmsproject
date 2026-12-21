<?php

use App\Http\Controllers\Web\AttendanceController;
use App\Http\Controllers\Web\AttendanceCorrectionController;
use App\Http\Controllers\Web\AttendanceMasterController;
use Illuminate\Support\Facades\Route;

// Absensi (docs/10 §2). Halaman milik sendiri: tanpa permission (pemilik = user->employee).
Route::controller(AttendanceController::class)->group(function () {
    Route::get('/attendance/check-in', 'checkIn')->name('attendance.check-in');
    Route::post('/attendance/check-in', 'checkInStore')->middleware('throttle:10,1')->name('attendance.check-in.store');
    Route::post('/attendance/check-out', 'checkOutStore')->middleware('throttle:10,1')->name('attendance.check-out.store');
    Route::get('/attendance', 'index')->name('attendance.index');
    // Rekap (HR/manager) — scope Employee::visibleTo.
    Route::get('/attendance/summary', 'summary')->middleware('can:attendance.view')->name('attendance.summary');
    Route::get('/attendance/summary/export', 'export')->middleware('can:attendance.view')->name('attendance.summary.export');
    // Foto dari disk private: pemilik atau attendance.view dalam scope (404 selain itu).
    Route::get('/attendance/{attendance}/photo/{kind}', 'photo')->whereIn('kind', ['in', 'out'])->name('attendance.photo');
});

Route::controller(AttendanceCorrectionController::class)->group(function () {
    Route::get('/attendance-corrections', 'index')->name('attendance-corrections.index');
    Route::get('/attendance-corrections/create', 'create')->name('attendance-corrections.create');
    Route::post('/attendance-corrections', 'store')->name('attendance-corrections.store');
});

// Master (HR).
Route::middleware('can:attendance.manage')->controller(AttendanceMasterController::class)->group(function () {
    Route::get('/work-locations', 'locations')->name('work-locations.index');
    Route::post('/work-locations', 'locationStore')->name('work-locations.store');
    Route::get('/work-locations/{workLocation}/edit', 'locationEdit')->name('work-locations.edit');
    Route::patch('/work-locations/{workLocation}', 'locationUpdate')->name('work-locations.update');
    Route::get('/work-schedules', 'schedules')->name('work-schedules.index');
    Route::post('/work-schedules', 'scheduleStore')->name('work-schedules.store');
    Route::get('/work-schedules/{workSchedule}/edit', 'scheduleEdit')->name('work-schedules.edit');
    Route::patch('/work-schedules/{workSchedule}', 'scheduleUpdate')->name('work-schedules.update');
    Route::get('/holidays', 'holidays')->name('holidays.index');
    Route::post('/holidays', 'holidayStore')->name('holidays.store');
    Route::get('/holidays/{holiday}/edit', 'holidayEdit')->name('holidays.edit');
    Route::patch('/holidays/{holiday}', 'holidayUpdate')->name('holidays.update');
    Route::delete('/holidays/{holiday}', 'holidayDestroy')->name('holidays.destroy');
});
