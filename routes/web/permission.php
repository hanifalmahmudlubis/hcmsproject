<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Izin (docs/10 §2, docs/17 Tahap 1).
// Halaman milik sendiri: tanpa permission (scope data lewat Policy di tahap modulnya).
Route::get('/permission-requests', StubPageController::class)->defaults('feature', 'permission')->defaults('title', 'Pengajuan Izin')->name('permission-requests.index');
Route::get('/permission-requests/create', StubPageController::class)->defaults('feature', 'permission')->defaults('title', 'Ajukan Izin')->name('permission-requests.create');
Route::get('/permission-requests/{permissionRequest}', StubPageController::class)->defaults('feature', 'permission')->defaults('title', 'Detail Pengajuan Izin')->name('permission-requests.show');
