<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use Illuminate\Support\Facades\Route;

// Pengumuman — docs/08 §3. GET & read untuk semua karyawan (target disaring di VisibleAnnouncements).
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('can:announcement.manage')->name('announcements.store');
Route::patch('/announcements/{announcement}', [AnnouncementController::class, 'update'])->middleware('can:announcement.manage')->whereUuid('announcement')->name('announcements.update');
Route::post('/announcements/{announcement}/read', [AnnouncementController::class, 'read'])->whereUuid('announcement')->name('announcements.read');
