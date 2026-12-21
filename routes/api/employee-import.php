<?php

use App\Http\Controllers\Api\V1\EmployeeImportController;
use Illuminate\Support\Facades\Route;

// Import karyawan (FR-EMP-08). File terpisah & urut abjad sebelum employee.php agar /employees/import tidak tertangkap /employees/{employee}.
Route::post('/employees/import', EmployeeImportController::class)->middleware('can:employee.import')->name('employees.import');
