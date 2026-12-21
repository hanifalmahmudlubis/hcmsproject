<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Lembur (docs/10 §2, docs/17 Tahap 1).
// Halaman milik sendiri: tanpa permission (scope data lewat Policy di tahap modulnya).
Route::get('/overtime-requests', StubPageController::class)->defaults('feature', 'overtime')->defaults('title', 'Pengajuan Lembur')->name('overtime-requests.index');
Route::get('/overtime-requests/create', StubPageController::class)->defaults('feature', 'overtime')->defaults('title', 'Ajukan Lembur')->name('overtime-requests.create');
Route::get('/overtime-requests/{overtimeRequest}', StubPageController::class)->defaults('feature', 'overtime')->defaults('title', 'Detail Pengajuan Lembur')->name('overtime-requests.show');
