<?php

use App\Http\Controllers\Web\EmployeeLoanController;
use App\Http\Controllers\Web\PayrollAdjustmentController;
use App\Http\Controllers\Web\PayrollComponentController;
use App\Http\Controllers\Web\PayrollReportController;
use App\Http\Controllers\Web\PayrollRunController;
use App\Http\Controllers\Web\PayrollSettingController;
use App\Http\Controllers\Web\PayslipController;
use Illuminate\Support\Facades\Route;

// Payroll (docs/10 §2 PY1–PY4, §4.4–4.5).

// Slip gaji — tanpa permission; pemilik (PUBLISHED) atau payroll.view dicek Policy, selain itu 404.
Route::controller(PayslipController::class)->group(function () {
    Route::get('/payslips', 'index')->name('payslips.index');
    Route::get('/payslips/{payslip}', 'show')->whereUuid('payslip')->name('payslips.show');
    // URL bertanda tangan 5 menit dari API GET /payslips/{id}/download atau halaman slip.
    Route::get('/payslips/{payslip}/download', 'download')->middleware('signed')->whereUuid('payslip')->name('payslips.download');
});

Route::controller(PayrollRunController::class)->group(function () {
    Route::get('/payroll/runs', 'index')->middleware('can:payroll.view')->name('payroll.runs.index');
    Route::get('/payroll/runs/create', 'create')->middleware('can:payroll.manage')->name('payroll.runs.create');
    Route::post('/payroll/periods', 'storePeriod')->middleware('can:payroll.manage')->name('payroll.periods.store');
    Route::post('/payroll/runs', 'store')->middleware('can:payroll.manage')->name('payroll.runs.store');
    Route::get('/payroll/runs/{run}', 'show')->middleware('can:payroll.view')->whereUuid('run')->name('payroll.runs.show');
    Route::post('/payroll/runs/{run}/calculate', 'calculate')->middleware('can:payroll.manage')->whereUuid('run')->name('payroll.runs.calculate');
    Route::post('/payroll/runs/{run}/review', 'review')->middleware('can:payroll.manage')->whereUuid('run')->name('payroll.runs.review');
    // payroll.manage ATAU payroll.lock → Policy reopen di controller.
    Route::post('/payroll/runs/{run}/reopen', 'reopen')->whereUuid('run')->name('payroll.runs.reopen');
    Route::post('/payroll/runs/{run}/lock', 'lock')->middleware('can:payroll.lock')->whereUuid('run')->name('payroll.runs.lock');
    Route::post('/payroll/runs/{run}/publish', 'publish')->middleware('can:payroll.publish')->whereUuid('run')->name('payroll.runs.publish');
    Route::get('/payroll/runs/{run}/export', 'export')->middleware('can:payroll.export')->whereUuid('run')->name('payroll.runs.export');
    Route::get('/payroll/items/{item}', 'item')->middleware('can:payroll.view')->whereUuid('item')->name('payroll.items.show');
});

Route::middleware('can:payroll.configure')->group(function () {
    Route::get('/payroll/components', [PayrollComponentController::class, 'index'])->name('payroll.components.index');
    Route::post('/payroll/components', [PayrollComponentController::class, 'store'])->name('payroll.components.store');
    Route::get('/payroll/components/{component:code}/edit', [PayrollComponentController::class, 'edit'])->name('payroll.components.edit');
    Route::patch('/payroll/components/{component:code}', [PayrollComponentController::class, 'update'])->name('payroll.components.update');
    Route::get('/payroll/settings', [PayrollSettingController::class, 'index'])->name('payroll.settings.index');
    Route::post('/payroll/settings', [PayrollSettingController::class, 'store'])->name('payroll.settings.store');
    Route::get('/payroll/adjustments', [PayrollAdjustmentController::class, 'index'])->name('payroll.adjustments.index');
    Route::post('/payroll/adjustments', [PayrollAdjustmentController::class, 'store'])->name('payroll.adjustments.store');
});

Route::middleware('can:payroll.manage')->group(function () {
    Route::get('/payroll/loans', [EmployeeLoanController::class, 'index'])->name('payroll.loans.index');
    Route::post('/payroll/loans', [EmployeeLoanController::class, 'store'])->name('payroll.loans.store');
});

Route::get('/payroll/reports', PayrollReportController::class)->middleware('can:payroll.export')->name('payroll.reports.index');
