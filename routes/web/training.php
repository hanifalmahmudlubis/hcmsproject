<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Pelatihan & sertifikasi (M12) — Tahap 1 stub.
$page = fn (string $uri, string $title, string $name) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'training')->defaults('title', $title)->name($name);

// Kelola (HR) didaftarkan sebelum /trainings/{training} agar tidak tertangkap parameter.
$page('/trainings/manage', 'Kelola Pelatihan', 'trainings.manage')->middleware('can:training.manage');
$page('/trainings/create', 'Buat Pelatihan', 'trainings.create')->middleware('can:training.manage');

// Milik sendiri / katalog: semua karyawan.
$page('/trainings', 'Katalog Pelatihan', 'trainings.index');
$page('/trainings/{training}', 'Detail Pelatihan', 'trainings.show');
$page('/training-enrollments', 'Pendaftaran Pelatihan Saya', 'training-enrollments.index');
$page('/certifications', 'Sertifikasi Saya', 'certifications.index');
