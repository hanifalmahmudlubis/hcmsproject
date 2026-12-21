<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Employee & Organization (Tahap 1: halaman kerangka).
Route::get('/employees', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Karyawan')->middleware('can:employee.view')->name('employees.index');
Route::get('/employees/create', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Tambah Karyawan')->middleware('can:employee.create')->name('employees.create');
Route::get('/employees/import', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Import Karyawan')->middleware('can:employee.import')->name('employees.import');
Route::get('/employees/{employee}', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Detail Karyawan')->middleware('can:employee.view')->name('employees.show');
Route::get('/employees/{employee}/edit', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Ubah Karyawan')->middleware('can:employee.update')->name('employees.edit');
Route::get('/employees/{employee}/family', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Data Keluarga')->middleware('can:employee.view')->name('employees.family');

Route::get('/org-units', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Struktur Unit Organisasi')->middleware('can:org.view')->name('org-units.index');
Route::get('/positions', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Jabatan')->middleware('can:org.manage')->name('positions.index');
Route::get('/org-chart', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Bagan Organisasi')->middleware('can:org.view')->name('org-chart.index');

Route::get('/team', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Tim Saya')->middleware('can:team.view')->name('team.index');
