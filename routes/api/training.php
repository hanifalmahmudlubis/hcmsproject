<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Pelatihan & sertifikasi — docs/08 §3 (Tahap 1: stub 501). Tanpa permission = katalog/milik sendiri.
Route::get('/trainings', NotImplementedController::class)->defaults('feature', 'training')->name('trainings.index');
Route::post('/trainings', NotImplementedController::class)->defaults('feature', 'training')->middleware('can:training.manage')->name('trainings.store');
Route::get('/trainings/{training}', NotImplementedController::class)->defaults('feature', 'training')->name('trainings.show');
Route::patch('/trainings/{training}', NotImplementedController::class)->defaults('feature', 'training')->middleware('can:training.manage')->name('trainings.update');
Route::post('/trainings/{training}/register', NotImplementedController::class)->defaults('feature', 'training')->name('trainings.register');
Route::get('/certifications', NotImplementedController::class)->defaults('feature', 'training')->name('certifications.index');
Route::post('/certifications', NotImplementedController::class)->defaults('feature', 'training')->name('certifications.store');
