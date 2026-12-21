<?php

use App\Http\Controllers\Web\CertificationController;
use App\Http\Controllers\Web\TrainingController;
use Illuminate\Support\Facades\Route;

// Pelatihan & sertifikasi (M12, Tahap 12). Kelola didaftarkan sebelum /trainings/{training} agar tidak tertangkap parameter.
Route::middleware('can:training.manage')->group(function () {
    Route::get('/trainings/manage', [TrainingController::class, 'manage'])->name('trainings.manage');
    Route::get('/trainings/create', [TrainingController::class, 'create'])->name('trainings.create');
    Route::post('/trainings', [TrainingController::class, 'store'])->name('trainings.store');
    Route::patch('/trainings/{training}/participants/{employee}', [TrainingController::class, 'result'])->whereUuid(['training', 'employee'])->name('trainings.participants.result');
    Route::post('/trainings/{training}/participants/{employee}/certificate', [TrainingController::class, 'certificate'])->whereUuid(['training', 'employee'])->name('trainings.participants.certificate');
});

// Milik sendiri / katalog: semua karyawan.
Route::get('/trainings', [TrainingController::class, 'index'])->name('trainings.index');
Route::get('/trainings/{training}', [TrainingController::class, 'show'])->whereUuid('training')->name('trainings.show');
Route::post('/trainings/{training}/register', [TrainingController::class, 'register'])->whereUuid('training')->name('trainings.register');
Route::delete('/trainings/{training}/register', [TrainingController::class, 'cancel'])->whereUuid('training')->name('trainings.cancel');
Route::get('/training-enrollments', [TrainingController::class, 'enrollments'])->name('training-enrollments.index');
Route::get('/certifications', [CertificationController::class, 'index'])->name('certifications.index');
Route::post('/certifications', [CertificationController::class, 'store'])->name('certifications.store');
Route::get('/certifications/{certification}/file', [CertificationController::class, 'file'])->whereUuid('certification')->name('certifications.file');
