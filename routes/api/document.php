<?php

use App\Http\Controllers\Api\V1\DocumentController;
use Illuminate\Support\Facades\Route;

// Dokumen — docs/08 §3. GET tanpa permission: pemilik boleh baca (FR-DOC-03), scope via Document::readableBy.
Route::get('/employees/{employee}/documents', [DocumentController::class, 'index'])->name('employees.documents.index');
Route::post('/employees/{employee}/documents', [DocumentController::class, 'store'])->middleware('can:document.manage')->name('employees.documents.store');
Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->middleware('can:document.manage')->name('documents.destroy');
