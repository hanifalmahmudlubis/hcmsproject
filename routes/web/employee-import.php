<?php

use App\Http\Controllers\Web\StubPageController;
use Illuminate\Support\Facades\Route;

// Import karyawan (FR-EMP-08). File terpisah & urut abjad sebelum employee.php agar /employees/import tidak tertangkap /employees/{employee}.
Route::get('/employees/import', StubPageController::class)->defaults('feature', 'employee')->defaults('title', 'Import Karyawan')->middleware('can:employee.import')->name('employees.import');
