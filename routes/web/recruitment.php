<?php

use App\Http\Controllers\Web\JobApplicationController;
use App\Http\Controllers\Web\JobPostingController;
use App\Http\Controllers\Web\JobRequisitionController;
use Illuminate\Support\Facades\Route;

// Rekrutmen (M11, Tahap 12). Halaman karir publik (/careers) ada di routes/web.php (di luar auth).
// Requisition: Policy (pemohon recruitment.request / recruiter recruitment.manage).
Route::get('/job-requisitions', [JobRequisitionController::class, 'index'])->name('job-requisitions.index');
Route::get('/job-requisitions/create', [JobRequisitionController::class, 'create'])->name('job-requisitions.create');
Route::post('/job-requisitions', [JobRequisitionController::class, 'store'])->name('job-requisitions.store');
Route::get('/job-requisitions/{jobRequisition}', [JobRequisitionController::class, 'show'])->whereUuid('jobRequisition')->name('job-requisitions.show');

Route::middleware('can:recruitment.manage')->group(function () {
    Route::get('/job-postings', [JobPostingController::class, 'index'])->name('job-postings.index');
    Route::get('/job-postings/create', [JobPostingController::class, 'create'])->name('job-postings.create');
    Route::post('/job-postings', [JobPostingController::class, 'store'])->name('job-postings.store');
    Route::get('/job-postings/{jobPosting}', [JobPostingController::class, 'show'])->whereUuid('jobPosting')->name('job-postings.show');
    Route::patch('/job-postings/{jobPosting}', [JobPostingController::class, 'update'])->whereUuid('jobPosting')->name('job-postings.update');
    Route::get('/applications', [JobApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [JobApplicationController::class, 'show'])->whereUuid('application')->name('applications.show');
    Route::get('/applications/{application}/cv', [JobApplicationController::class, 'cv'])->whereUuid('application')->name('applications.cv');
    Route::post('/applications/{application}/stage', [JobApplicationController::class, 'stage'])->whereUuid('application')->name('applications.stage');
    Route::post('/applications/{application}/hire', [JobApplicationController::class, 'hire'])->whereUuid('application')->name('applications.hire');
});
