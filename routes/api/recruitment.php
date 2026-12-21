<?php

use App\Http\Controllers\Api\V1\JobApplicationController;
use App\Http\Controllers\Api\V1\JobPostingController;
use App\Http\Controllers\Api\V1\JobRequisitionController;
use Illuminate\Support\Facades\Route;

// Rekrutmen (M11, Tahap 12). /public/jobs* ada di routes/api.php (di luar auth:sanctum).
// Requisition: Policy (pemohon recruitment.request / recruiter recruitment.manage); lainnya recruitment.manage.
Route::get('/job-requisitions', [JobRequisitionController::class, 'index'])->name('job-requisitions.index');
Route::post('/job-requisitions', [JobRequisitionController::class, 'store'])->name('job-requisitions.store');
Route::get('/job-requisitions/{jobRequisition}', [JobRequisitionController::class, 'show'])->whereUuid('jobRequisition')->name('job-requisitions.show');
Route::patch('/job-requisitions/{jobRequisition}', [JobRequisitionController::class, 'update'])->whereUuid('jobRequisition')->name('job-requisitions.update');

Route::middleware('can:recruitment.manage')->group(function () {
    Route::get('/job-postings', [JobPostingController::class, 'index'])->name('job-postings.index');
    Route::post('/job-postings', [JobPostingController::class, 'store'])->name('job-postings.store');
    Route::get('/job-postings/{jobPosting}', [JobPostingController::class, 'show'])->whereUuid('jobPosting')->name('job-postings.show');
    Route::patch('/job-postings/{jobPosting}', [JobPostingController::class, 'update'])->whereUuid('jobPosting')->name('job-postings.update');
    Route::get('/applications', [JobApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [JobApplicationController::class, 'show'])->whereUuid('application')->name('applications.show');
    Route::get('/applications/{application}/cv', [JobApplicationController::class, 'cv'])->whereUuid('application')->name('applications.cv');
    Route::post('/applications/{application}/stage', [JobApplicationController::class, 'stage'])->whereUuid('application')->name('applications.stage');
    Route::post('/applications/{application}/hire', [JobApplicationController::class, 'hire'])->whereUuid('application')->name('applications.hire');
});
