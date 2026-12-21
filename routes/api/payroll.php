<?php

use App\Http\Controllers\Api\V1\EmployeeLoanController;
use App\Http\Controllers\Api\V1\PayrollAdjustmentController;
use App\Http\Controllers\Api\V1\PayrollComponentController;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Api\V1\PayrollRunController;
use App\Http\Controllers\Api\V1\PayrollSettingController;
use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Payroll (docs/08 §Payroll). Publish/export/slip = Tahap 8 (masih 501).
$stub = fn (string $method, string $uri) => Route::$method($uri, NotImplementedController::class)->defaults('feature', 'payroll');

Route::middleware('can:payroll.manage')->controller(PayrollPeriodController::class)->group(function () {
    Route::get('/payroll/periods', 'index')->name('payroll.periods.index');
    Route::post('/payroll/periods', 'store')->name('payroll.periods.store');
});

Route::controller(PayrollRunController::class)->group(function () {
    Route::post('/payroll/runs', 'store')->middleware('can:payroll.manage')->name('payroll.runs.store');
    Route::get('/payroll/runs/{run}', 'show')->middleware('can:payroll.view')->whereUuid('run')->name('payroll.runs.show');
    Route::post('/payroll/runs/{run}/calculate', 'calculate')->middleware('can:payroll.manage')->whereUuid('run')->name('payroll.runs.calculate');
    Route::get('/payroll/runs/{run}/items', 'items')->middleware('can:payroll.view')->whereUuid('run')->name('payroll.runs.items');
    Route::post('/payroll/runs/{run}/review', 'review')->middleware('can:payroll.manage')->whereUuid('run')->name('payroll.runs.review');
    // payroll.manage ATAU payroll.lock → dicek Policy reopen di controller.
    Route::post('/payroll/runs/{run}/reopen', 'reopen')->whereUuid('run')->name('payroll.runs.reopen');
    Route::post('/payroll/runs/{run}/lock', 'lock')->middleware('can:payroll.lock')->whereUuid('run')->name('payroll.runs.lock');
});
$stub('post', '/payroll/runs/{run}/publish')->middleware('can:payroll.publish')->name('payroll.runs.publish');
$stub('get', '/payroll/runs/{run}/export')->middleware('can:payroll.export')->name('payroll.runs.export');

Route::middleware('can:payroll.configure')->group(function () {
    Route::get('/payroll/components', [PayrollComponentController::class, 'index'])->name('payroll.components.index');
    Route::post('/payroll/components', [PayrollComponentController::class, 'store'])->name('payroll.components.store');
    Route::put('/payroll/components/{component:code}', [PayrollComponentController::class, 'update'])->name('payroll.components.update');
    Route::get('/payroll/settings', [PayrollSettingController::class, 'index'])->name('payroll.settings.index');
    Route::post('/payroll/settings', [PayrollSettingController::class, 'store'])->name('payroll.settings.store');
    Route::get('/payroll/adjustments', [PayrollAdjustmentController::class, 'index'])->name('payroll.adjustments.index');
    Route::post('/payroll/adjustments', [PayrollAdjustmentController::class, 'store'])->name('payroll.adjustments.store');
});

Route::middleware('can:payroll.manage')->controller(EmployeeLoanController::class)->group(function () {
    Route::get('/payroll/loans', 'index')->name('payroll.loans.index');
    Route::post('/payroll/loans', 'store')->name('payroll.loans.store');
});

// Milik sendiri (PUBLISHED saja) — scope pemilik di Policy saat implementasi.
$stub('get', '/payslips')->name('payslips.index');
$stub('get', '/payslips/{payslip}/download')->name('payslips.download');
