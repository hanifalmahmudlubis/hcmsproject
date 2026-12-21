<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Payroll (docs/08 §Payroll). Tahap 1: semua 501 NOT_IMPLEMENTED.
$stub = fn (string $method, string $uri) => Route::$method($uri, NotImplementedController::class)->defaults('feature', 'payroll');

$stub('get', '/payroll/periods')->middleware('can:payroll.manage')->name('payroll.periods.index');
$stub('post', '/payroll/periods')->middleware('can:payroll.manage')->name('payroll.periods.store');
$stub('post', '/payroll/runs')->middleware('can:payroll.manage')->name('payroll.runs.store');
$stub('get', '/payroll/runs/{run}')->middleware('can:payroll.view')->name('payroll.runs.show');
$stub('post', '/payroll/runs/{run}/calculate')->middleware('can:payroll.manage')->name('payroll.runs.calculate');
$stub('get', '/payroll/runs/{run}/items')->middleware('can:payroll.view')->name('payroll.runs.items');
$stub('post', '/payroll/runs/{run}/review')->middleware('can:payroll.manage')->name('payroll.runs.review');
$stub('post', '/payroll/runs/{run}/lock')->middleware('can:payroll.lock')->name('payroll.runs.lock');
$stub('post', '/payroll/runs/{run}/publish')->middleware('can:payroll.publish')->name('payroll.runs.publish');
$stub('get', '/payroll/runs/{run}/export')->middleware('can:payroll.export')->name('payroll.runs.export');
$stub('get', '/payroll/components')->middleware('can:payroll.configure')->name('payroll.components.index');
$stub('post', '/payroll/components')->middleware('can:payroll.configure')->name('payroll.components.store');
$stub('get', '/payroll/settings')->middleware('can:payroll.configure')->name('payroll.settings.index');
$stub('post', '/payroll/settings')->middleware('can:payroll.configure')->name('payroll.settings.store');
$stub('get', '/payroll/adjustments')->middleware('can:payroll.configure')->name('payroll.adjustments.index');
$stub('post', '/payroll/adjustments')->middleware('can:payroll.configure')->name('payroll.adjustments.store');

// Milik sendiri (PUBLISHED saja) — scope pemilik di Policy saat implementasi.
$stub('get', '/payslips')->name('payslips.index');
$stub('get', '/payslips/{payslip}/download')->name('payslips.download');
