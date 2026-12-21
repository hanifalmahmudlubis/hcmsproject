<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AttendanceCorrectionController;
use App\Http\Controllers\Api\V1\AttendanceMasterController;
use Illuminate\Support\Facades\Route;

// Attendance — docs/08 §3. Absen & koreksi milik sendiri: tanpa permission (pemilik = user->employee);
// data karyawan lain: attendance.view + Employee::visibleTo di controller (404 di luar scope).
Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
Route::get('/attendance/today', [AttendanceController::class, 'today'])->name('attendance.today');
Route::get('/attendance/summary', [AttendanceController::class, 'summary'])->middleware(['abilities:attendance.read', 'can:attendance.view'])->name('attendance.summary');
Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
Route::post('/attendance-corrections', [AttendanceCorrectionController::class, 'store'])->name('attendance-corrections.store');
// Kalender libur dibaca semua karyawan (hitung hari kerja di form cuti); hanya HR yang menulis.
Route::get('/holidays', [AttendanceMasterController::class, 'holidayIndex'])->name('holidays.index');
Route::post('/holidays', [AttendanceMasterController::class, 'holidayStore'])->middleware('can:attendance.manage')->name('holidays.store');
// Master lokasi & jadwal: belum ada di docs/08, ditambahkan untuk halaman master (docs/10 HR3).
Route::middleware('can:attendance.manage')->controller(AttendanceMasterController::class)->group(function () {
    Route::get('/work-locations', 'locationIndex')->name('work-locations.index');
    Route::post('/work-locations', 'locationStore')->name('work-locations.store');
    Route::patch('/work-locations/{workLocation}', 'locationUpdate')->name('work-locations.update');
    Route::get('/work-schedules', 'scheduleIndex')->name('work-schedules.index');
    Route::post('/work-schedules', 'scheduleStore')->name('work-schedules.store');
    Route::patch('/work-schedules/{workSchedule}', 'scheduleUpdate')->name('work-schedules.update');
});
