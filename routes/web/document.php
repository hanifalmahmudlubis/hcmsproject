<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Dokumen (M13) — Tahap 1 stub.
$page = fn (string $uri, string $title, string $name) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'document')->defaults('title', $title)->name($name);

$page('/documents', 'Dokumen Saya', 'documents.mine');
$page('/employees/{employee}/documents', 'Dokumen Karyawan', 'employees.documents.index')
    ->middleware('permission:document.view|document.manage');
