<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Payroll (docs/10 §2 PY1–PY4, §4.4–4.5). Tahap 1: halaman stub.
$page = fn (string $uri, string $title) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'payroll')->defaults('title', $title);

// Slip gaji milik sendiri — tanpa permission (scope pemilik di Policy saat implementasi).
$page('/payslips', 'Slip Gaji')->name('payslips.index');
$page('/payslips/{payslip}', 'Detail Slip Gaji')->name('payslips.show');

$page('/payroll/runs', 'Periode & Run Payroll')->middleware('can:payroll.view')->name('payroll.runs.index');
$page('/payroll/runs/create', 'Buat Run Payroll')->middleware('can:payroll.manage')->name('payroll.runs.create');
$page('/payroll/runs/{run}', 'Detail Run Payroll')->middleware('can:payroll.view')->name('payroll.runs.show');
$page('/payroll/components', 'Komponen Payroll')->middleware('can:payroll.configure')->name('payroll.components.index');
$page('/payroll/settings', 'Tarif & Pengaturan Payroll')->middleware('can:payroll.configure')->name('payroll.settings.index');
$page('/payroll/adjustments', 'Adjustment Payroll')->middleware('can:payroll.configure')->name('payroll.adjustments.index');
$page('/payroll/loans', 'Pinjaman Karyawan')->middleware('can:payroll.manage')->name('payroll.loans.index');
$page('/payroll/reports', 'Laporan & Export Payroll')->middleware('can:payroll.export')->name('payroll.reports.index');
