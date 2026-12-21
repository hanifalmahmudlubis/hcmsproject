<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Import karyawan (FR-EMP-08). File terpisah & urut abjad sebelum employee.php agar /employees/import tidak tertangkap /employees/{employee}.
Route::post('/employees/import', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.import')->name('employees.import');
