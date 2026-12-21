<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Kinerja (docs/08 §Performance). Tahap 1: semua 501 NOT_IMPLEMENTED.
$stub = fn (string $method, string $uri) => Route::$method($uri, NotImplementedController::class)->defaults('feature', 'performance');

$stub('get', '/performance/periods')->middleware('can:performance.manage')->name('performance.periods.index');
$stub('post', '/performance/periods')->middleware('can:performance.manage')->name('performance.periods.store');
// Daftar & self-assess: milik sendiri (scope di Policy saat implementasi).
$stub('get', '/performance/reviews')->name('performance.reviews.index');
$stub('post', '/performance/reviews')->middleware('can:performance.manage')->name('performance.reviews.store');
$stub('post', '/performance/reviews/{review}/self-assess')->name('performance.reviews.self-assess');
$stub('post', '/performance/reviews/{review}/manager-assess')->middleware('can:performance.view')->name('performance.reviews.manager-assess');
$stub('post', '/performance/reviews/{review}/finalize')->middleware('can:performance.manage')->name('performance.reviews.finalize');
