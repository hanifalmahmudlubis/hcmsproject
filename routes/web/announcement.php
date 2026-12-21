<?php

use App\Http\Controllers\Web\AnnouncementController;
use Illuminate\Support\Facades\Route;

// Pengumuman (M14). Route kelola (HR) didaftarkan sebelum /announcements/{announcement}.
Route::controller(AnnouncementController::class)->group(function () {
    Route::get('/announcements/manage', 'manage')->middleware('can:announcement.manage')->name('announcements.manage');
    Route::get('/announcements/create', 'create')->middleware('can:announcement.manage')->name('announcements.create');
    Route::post('/announcements', 'store')->middleware('can:announcement.manage')->name('announcements.store');
    Route::get('/announcements/{announcement}/edit', 'edit')->middleware('can:announcement.manage')->whereUuid('announcement')->name('announcements.edit');
    Route::patch('/announcements/{announcement}', 'update')->middleware('can:announcement.manage')->whereUuid('announcement')->name('announcements.update');

    Route::get('/announcements', 'index')->name('announcements.index');
    Route::get('/announcements/{announcement}', 'show')->whereUuid('announcement')->name('announcements.show');
});
