<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Organization — unit, jabatan, bagan (docs/03, FR-ORG).
Route::get('/org-units', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.view')->name('org-units.index');
Route::post('/org-units', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.manage')->name('org-units.store');
Route::patch('/org-units/{orgUnit}', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.manage')->name('org-units.update');
Route::get('/positions', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.manage')->name('positions.index');
Route::post('/positions', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.manage')->name('positions.store');
Route::patch('/positions/{position}', NotImplementedController::class)->defaults('feature', 'organization')->middleware('can:org.manage')->name('positions.update');
