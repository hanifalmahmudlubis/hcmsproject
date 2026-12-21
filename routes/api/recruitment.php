<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Rekrutmen — docs/08 §3 (Tahap 1: stub 501). /public/jobs* harus di luar auth:sanctum: belum didaftarkan.
Route::get('/job-requisitions', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-requisitions.index');
Route::post('/job-requisitions', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-requisitions.store');
Route::get('/job-requisitions/{jobRequisition}', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-requisitions.show');
Route::patch('/job-requisitions/{jobRequisition}', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-requisitions.update');
Route::get('/job-postings', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-postings.index');
Route::post('/job-postings', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-postings.store');
Route::get('/job-postings/{jobPosting}', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-postings.show');
Route::patch('/job-postings/{jobPosting}', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('job-postings.update');
Route::get('/applications', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('applications.index');
Route::get('/applications/{application}', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('applications.show');
Route::post('/applications/{application}/stage', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('applications.stage');
Route::post('/applications/{application}/hire', NotImplementedController::class)->defaults('feature', 'recruitment')->middleware('can:recruitment.manage')->name('applications.hire');
