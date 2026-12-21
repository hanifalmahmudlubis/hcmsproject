<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Dokumen — docs/08 §3 (Tahap 1: stub 501). GET tanpa permission: pemilik boleh baca (FR-DOC-03), scope via DocumentPolicy di Tahap 11.
Route::get('/employees/{employee}/documents', NotImplementedController::class)->defaults('feature', 'document')->name('employees.documents.index');
Route::post('/employees/{employee}/documents', NotImplementedController::class)->defaults('feature', 'document')->middleware('can:document.manage')->name('employees.documents.store');
Route::get('/documents/{document}/download', NotImplementedController::class)->defaults('feature', 'document')->name('documents.download');
Route::delete('/documents/{document}', NotImplementedController::class)->defaults('feature', 'document')->middleware('can:document.manage')->name('documents.destroy');
