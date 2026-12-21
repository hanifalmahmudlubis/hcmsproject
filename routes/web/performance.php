<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Kinerja (docs/17 Tahap 1: periode, penilaian saya, penilaian tim). Tahap 1: halaman stub.
$page = fn (string $uri, string $title) => Route::get($uri, StubPageController::class)
    ->defaults('feature', 'performance')->defaults('title', $title);

$page('/performance/reviews', 'Penilaian Kinerja Saya')->name('performance.reviews.index');
$page('/performance/reviews/{review}', 'Detail Penilaian Kinerja')->name('performance.reviews.show');
$page('/performance/team', 'Penilaian Kinerja Tim')->middleware('can:performance.view')->name('performance.team.index');
$page('/performance/periods', 'Periode Penilaian Kinerja')->middleware('can:performance.manage')->name('performance.periods.index');
