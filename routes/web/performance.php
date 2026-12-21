<?php

use App\Http\Controllers\Web\PerformanceController as C;
use Illuminate\Support\Facades\Route;

// Kinerja (FR-KPI): penilaian saya, tim, periode (HR), detail & aksi, riwayat karyawan.
Route::get('/performance/reviews', [C::class, 'reviews'])->name('performance.reviews.index');
Route::get('/performance/reviews/{review}', [C::class, 'show'])->name('performance.reviews.show')->whereUuid('review');
Route::put('/performance/reviews/{review}/targets', [C::class, 'targets'])->name('performance.reviews.targets')->whereUuid('review');
Route::post('/performance/reviews/{review}/self-assess', [C::class, 'selfAssess'])->name('performance.reviews.self-assess')->whereUuid('review');
Route::post('/performance/reviews/{review}/manager-assess', [C::class, 'managerAssess'])->name('performance.reviews.manager-assess')->whereUuid('review');
Route::post('/performance/reviews/{review}/finalize', [C::class, 'finalize'])->middleware('can:performance.manage')->name('performance.reviews.finalize')->whereUuid('review');
Route::get('/performance/team', [C::class, 'team'])->middleware('can:performance.view')->name('performance.team.index');
Route::get('/performance/employees/{employee}/reviews', [C::class, 'history'])->name('performance.employees.reviews')->whereUuid('employee');
Route::get('/performance/periods', [C::class, 'periods'])->middleware('can:performance.manage')->name('performance.periods.index');
Route::post('/performance/periods', [C::class, 'storePeriod'])->middleware('can:performance.manage')->name('performance.periods.store');
Route::post('/performance/periods/{period}/open', [C::class, 'openPeriod'])->middleware('can:performance.manage')->name('performance.periods.open')->whereUuid('period');
Route::post('/performance/periods/{period}/close', [C::class, 'closePeriod'])->middleware('can:performance.manage')->name('performance.periods.close')->whereUuid('period');
