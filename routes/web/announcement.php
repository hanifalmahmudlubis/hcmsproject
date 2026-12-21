<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Pengumuman (M14) — Tahap 1 stub.
$page = fn (string $uri, string $title, string $name) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'announcement')->defaults('title', $title)->name($name);

// Kelola (HR) didaftarkan sebelum /announcements/{announcement}.
$page('/announcements/manage', 'Kelola Pengumuman', 'announcements.manage')->middleware('can:announcement.manage');
$page('/announcements/create', 'Buat Pengumuman', 'announcements.create')->middleware('can:announcement.manage');

$page('/announcements', 'Pengumuman', 'announcements.index');
$page('/announcements/{announcement}', 'Detail Pengumuman', 'announcements.show');
