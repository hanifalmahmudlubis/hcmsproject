<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Attendance — docs/08 §3 (Tahap 1: stub 501).
// Absen & koreksi milik sendiri: tanpa permission; scope employee_id lewat Policy di Tahap 4.
Route::post('/attendance/check-in', NotImplementedController::class)->defaults('feature', 'attendance')->name('attendance.check-in');
Route::post('/attendance/check-out', NotImplementedController::class)->defaults('feature', 'attendance')->name('attendance.check-out');
Route::get('/attendance/today', NotImplementedController::class)->defaults('feature', 'attendance')->name('attendance.today');
Route::get('/attendance/summary', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.view')->name('attendance.summary');
Route::get('/attendance', NotImplementedController::class)->defaults('feature', 'attendance')->name('attendance.index');
Route::post('/attendance-corrections', NotImplementedController::class)->defaults('feature', 'attendance')->name('attendance-corrections.store');
// Kalender libur dibaca semua karyawan (hitung hari kerja di form cuti); hanya HR yang menulis.
Route::get('/holidays', NotImplementedController::class)->defaults('feature', 'attendance')->name('holidays.index');
Route::post('/holidays', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('holidays.store');
// Master lokasi & jadwal: belum ada di docs/08, ditambahkan untuk halaman master (docs/10 HR3).
Route::get('/work-locations', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-locations.index');
Route::post('/work-locations', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-locations.store');
Route::patch('/work-locations/{workLocation}', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-locations.update');
Route::get('/work-schedules', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-schedules.index');
Route::post('/work-schedules', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-schedules.store');
Route::patch('/work-schedules/{workSchedule}', NotImplementedController::class)->defaults('feature', 'attendance')->middleware('can:attendance.manage')->name('work-schedules.update');
