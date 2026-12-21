<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Rekrutmen (M11) — Tahap 1 stub. Halaman karir publik (/careers) harus di luar grup auth: belum didaftarkan.
Route::middleware('can:recruitment.manage')->group(function () {
    $page = fn (string $uri, string $title, string $name) => Route::get($uri, StubPageController::class)
        ->defaults('feature', 'recruitment')->defaults('title', $title)->name($name);

    $page('/job-requisitions', 'Permintaan Tenaga Kerja', 'job-requisitions.index');
    $page('/job-requisitions/create', 'Buat Permintaan Tenaga Kerja', 'job-requisitions.create');
    $page('/job-requisitions/{jobRequisition}', 'Detail Permintaan Tenaga Kerja', 'job-requisitions.show');
    $page('/job-postings', 'Lowongan', 'job-postings.index');
    $page('/job-postings/create', 'Buat Lowongan', 'job-postings.create');
    $page('/job-postings/{jobPosting}', 'Detail Lowongan', 'job-postings.show');
    $page('/applications', 'Lamaran', 'applications.index');
    $page('/applications/{application}', 'Detail Lamaran', 'applications.show');
});
