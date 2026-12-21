<?php

use App\Http\Controllers\Api\V1\PerformancePeriodController as Period;
use App\Http\Controllers\Api\V1\PerformanceReviewController as Review;
use Illuminate\Support\Facades\Route;

// Kinerja / KPI (docs/08 §Performance, FR-KPI). Scope & kepemilikan diperiksa di Policy/controller.
Route::get('/performance/periods', [Period::class, 'index'])->middleware('can:performance.manage')->name('performance.periods.index');
Route::post('/performance/periods', [Period::class, 'store'])->middleware('can:performance.manage')->name('performance.periods.store');
Route::put('/performance/periods/{period}', [Period::class, 'update'])->middleware('can:performance.manage')->name('performance.periods.update')->whereUuid('period');
Route::delete('/performance/periods/{period}', [Period::class, 'destroy'])->middleware('can:performance.manage')->name('performance.periods.destroy')->whereUuid('period');
Route::post('/performance/periods/{period}/open', [Period::class, 'open'])->middleware('can:performance.manage')->name('performance.periods.open')->whereUuid('period');
Route::post('/performance/periods/{period}/close', [Period::class, 'close'])->middleware('can:performance.manage')->name('performance.periods.close')->whereUuid('period');

Route::get('/performance/reviews', [Review::class, 'index'])->name('performance.reviews.index');
Route::post('/performance/reviews', [Review::class, 'store'])->middleware('can:performance.manage')->name('performance.reviews.store');
Route::get('/performance/reviews/{review}', [Review::class, 'show'])->name('performance.reviews.show')->whereUuid('review');
Route::put('/performance/reviews/{review}/targets', [Review::class, 'targets'])->middleware('can:performance.view')->name('performance.reviews.targets')->whereUuid('review');
Route::post('/performance/reviews/{review}/self-assess', [Review::class, 'selfAssess'])->name('performance.reviews.self-assess')->whereUuid('review');
Route::post('/performance/reviews/{review}/manager-assess', [Review::class, 'managerAssess'])->middleware('can:performance.view')->name('performance.reviews.manager-assess')->whereUuid('review');
Route::post('/performance/reviews/{review}/finalize', [Review::class, 'finalize'])->middleware('can:performance.manage')->name('performance.reviews.finalize')->whereUuid('review');
Route::get('/performance/employees/{employee}/reviews', [Review::class, 'history'])->name('performance.employees.reviews')->whereUuid('employee');
