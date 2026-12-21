<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Pengumuman — docs/08 §3 (Tahap 1: stub 501).
Route::get('/announcements', NotImplementedController::class)->defaults('feature', 'announcement')->name('announcements.index');
Route::post('/announcements', NotImplementedController::class)->defaults('feature', 'announcement')->middleware('can:announcement.manage')->name('announcements.store');
Route::patch('/announcements/{announcement}', NotImplementedController::class)->defaults('feature', 'announcement')->middleware('can:announcement.manage')->name('announcements.update');
Route::post('/announcements/{announcement}/read', NotImplementedController::class)->defaults('feature', 'announcement')->name('announcements.read');
