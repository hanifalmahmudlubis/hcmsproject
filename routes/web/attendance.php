<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Absensi (docs/10 §2, docs/17 Tahap 1).
// Halaman milik sendiri: tanpa permission (scope data lewat Policy di tahap modulnya).
Route::get('/attendance/check-in', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Check-in / Check-out')->name('attendance.check-in');
Route::get('/attendance', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Riwayat Kehadiran')->name('attendance.index');
Route::get('/attendance-corrections', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Koreksi Absen')->name('attendance-corrections.index');
Route::get('/attendance-corrections/create', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Ajukan Koreksi Absen')->name('attendance-corrections.create');

// Rekap & master (HR/manager).
Route::get('/attendance/summary', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Rekap Kehadiran')->middleware('can:attendance.view')->name('attendance.summary');
Route::get('/work-locations', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Lokasi Kerja')->middleware('can:attendance.manage')->name('work-locations.index');
Route::get('/work-schedules', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Jadwal Kerja')->middleware('can:attendance.manage')->name('work-schedules.index');
Route::get('/holidays', StubPageController::class)->defaults('feature', 'attendance')->defaults('title', 'Hari Libur')->middleware('can:attendance.manage')->name('holidays.index');
