<?php

use App\Http\Controllers\Api\V1\OrgUnitController;
use App\Http\Controllers\Api\V1\PositionController;
use Illuminate\Support\Facades\Route;

// Organization — unit, jabatan (docs/03, FR-ORG). Unit & jabatan diidentifikasi lewat `code` (tidak punya public_id).
Route::get('/org-units', [OrgUnitController::class, 'index'])->middleware('can:org.view')->name('org-units.index');
Route::post('/org-units', [OrgUnitController::class, 'store'])->middleware('can:org.manage')->name('org-units.store');
Route::patch('/org-units/{orgUnit:code}', [OrgUnitController::class, 'update'])->middleware('can:org.manage')->name('org-units.update');
Route::get('/positions', [PositionController::class, 'index'])->middleware('can:org.manage')->name('positions.index');
Route::post('/positions', [PositionController::class, 'store'])->middleware('can:org.manage')->name('positions.store');
Route::patch('/positions/{position:code}', [PositionController::class, 'update'])->middleware('can:org.manage')->name('positions.update');
