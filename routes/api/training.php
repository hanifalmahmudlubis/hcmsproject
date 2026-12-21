<?php

use App\Http\Controllers\Api\V1\CertificationController;
use App\Http\Controllers\Api\V1\TrainingController;
use Illuminate\Support\Facades\Route;

// Pelatihan & sertifikasi (Tahap 12). Tanpa permission = katalog/milik sendiri; kelola = training.manage.
Route::get('/trainings', [TrainingController::class, 'index'])->name('trainings.index');
Route::post('/trainings', [TrainingController::class, 'store'])->middleware('can:training.manage')->name('trainings.store');
Route::get('/trainings/{training}', [TrainingController::class, 'show'])->whereUuid('training')->name('trainings.show');
Route::patch('/trainings/{training}', [TrainingController::class, 'update'])->middleware('can:training.manage')->whereUuid('training')->name('trainings.update');
Route::post('/trainings/{training}/register', [TrainingController::class, 'register'])->whereUuid('training')->name('trainings.register');
Route::delete('/trainings/{training}/register', [TrainingController::class, 'cancel'])->whereUuid('training')->name('trainings.cancel');
Route::get('/training-enrollments', [TrainingController::class, 'enrollments'])->name('training-enrollments.index');

Route::middleware('can:training.manage')->prefix('/trainings/{training}/participants')->whereUuid(['training', 'employee'])->group(function () {
    Route::get('/', [TrainingController::class, 'participants'])->name('trainings.participants');
    Route::patch('/{employee}', [TrainingController::class, 'result'])->name('trainings.participants.result');
    Route::post('/{employee}/certificate', [TrainingController::class, 'certificate'])->name('trainings.participants.certificate');
});

Route::get('/certifications', [CertificationController::class, 'index'])->name('certifications.index');
Route::post('/certifications', [CertificationController::class, 'store'])->name('certifications.store');
Route::get('/certifications/{certification}/file', [CertificationController::class, 'file'])->whereUuid('certification')->name('certifications.file');
