<?php

use App\Http\Controllers\Web\OrgChartController;
use App\Http\Controllers\Web\OrgUnitController;
use App\Http\Controllers\Web\PositionController;
use Illuminate\Support\Facades\Route;

// Organization — unit, jabatan, bagan (docs/03, FR-ORG). Unit & jabatan diidentifikasi lewat `code`.
Route::get('/org-units', [OrgUnitController::class, 'index'])->middleware('can:org.view')->name('org-units.index');
Route::post('/org-units', [OrgUnitController::class, 'store'])->middleware('can:org.manage')->name('org-units.store');
Route::get('/org-units/{orgUnit:code}/edit', [OrgUnitController::class, 'edit'])->middleware('can:org.manage')->name('org-units.edit');
Route::patch('/org-units/{orgUnit:code}', [OrgUnitController::class, 'update'])->middleware('can:org.manage')->name('org-units.update');
Route::get('/positions', [PositionController::class, 'index'])->middleware('can:org.manage')->name('positions.index');
Route::post('/positions', [PositionController::class, 'store'])->middleware('can:org.manage')->name('positions.store');
Route::get('/positions/{position:code}/edit', [PositionController::class, 'edit'])->middleware('can:org.manage')->name('positions.edit');
Route::patch('/positions/{position:code}', [PositionController::class, 'update'])->middleware('can:org.manage')->name('positions.update');
Route::get('/org-chart', OrgChartController::class)->middleware('can:org.view')->name('org-chart.index');
