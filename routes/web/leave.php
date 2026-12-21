<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Cuti (docs/10 §2, docs/17 Tahap 1).
// Halaman milik sendiri: tanpa permission (scope data lewat Policy di tahap modulnya).
Route::get('/leave-requests', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Pengajuan Cuti')->name('leave-requests.index');
Route::get('/leave-requests/create', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Ajukan Cuti')->name('leave-requests.create');
Route::get('/leave-requests/{leaveRequest}', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Detail Pengajuan Cuti')->name('leave-requests.show');
Route::get('/leave-balances', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Saldo Cuti')->name('leave-balances.index');

// Atasan & HR.
Route::get('/leave-calendar', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Kalender Cuti Tim')->middleware('can:leave.view')->name('leave-calendar.index');
Route::get('/leave-types', StubPageController::class)->defaults('feature', 'leave')->defaults('title', 'Jenis & Saldo Cuti')->middleware('can:leave.manage')->name('leave-types.index');
