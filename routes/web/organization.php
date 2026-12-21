<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Organization — unit, jabatan, bagan (docs/03, FR-ORG).
Route::get('/org-units', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Struktur Unit Organisasi')->middleware('can:org.view')->name('org-units.index');
Route::get('/positions', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Jabatan')->middleware('can:org.manage')->name('positions.index');
Route::get('/org-chart', StubPageController::class)->defaults('feature', 'organization')->defaults('title', 'Bagan Organisasi')->middleware('can:org.view')->name('org-chart.index');
