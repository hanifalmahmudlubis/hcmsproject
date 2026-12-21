<?php

use App\Http\Controllers\Web\DocumentController;
use Illuminate\Support\Facades\Route;

// Dokumen (M13). Route unduh bertanda tangan 5 menit (dari halaman atau API GET /documents/{id}/download).
Route::controller(DocumentController::class)->group(function () {
    Route::get('/documents', 'mine')->name('documents.mine');
    Route::get('/employees/{employee}/documents', 'index')->middleware('permission:document.view|document.manage')->name('employees.documents.index');
    Route::post('/employees/{employee}/documents', 'store')->middleware('can:document.manage')->name('employees.documents.store');
    Route::delete('/documents/{document}', 'destroy')->middleware('can:document.manage')->whereUuid('document')->name('documents.destroy');
    Route::get('/documents/{document}/download', 'download')->middleware('signed')->whereUuid('document')->name('documents.download');
});
