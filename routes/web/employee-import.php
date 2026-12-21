<?php

use App\Http\Controllers\Web\EmployeeImportController;
use Illuminate\Support\Facades\Route;

// Import karyawan (FR-EMP-08). File terpisah & urut abjad sebelum employee.php agar /employees/import tidak tertangkap /employees/{employee}.
Route::middleware('can:employee.import')->group(function () {
    Route::get('/employees/import', [EmployeeImportController::class, 'create'])->name('employees.import');
    Route::post('/employees/import', [EmployeeImportController::class, 'store'])->name('employees.import.store');
    Route::get('/employees/import/template', [EmployeeImportController::class, 'template'])->name('employees.import.template');
});
