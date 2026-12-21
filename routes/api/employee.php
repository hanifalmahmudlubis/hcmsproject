<?php

use App\Http\Controllers\Api\V1\EmployeeController;
use Illuminate\Support\Facades\Route;

// Employee — docs/08 §3. Detail/keluarga/atasan tanpa middleware `can:` agar karyawan bisa akses datanya
// sendiri; otorisasi di controller lewat EmployeePolicy + scope visibleTo (404 di luar scope).
Route::controller(EmployeeController::class)->prefix('employees')->name('employees.')->group(function () {
    Route::get('/', 'index')->middleware(['abilities:employees.read', 'can:employee.view'])->name('index');
    Route::post('/', 'store')->middleware('can:employee.create')->name('store');
    Route::get('/{employee}', 'show')->middleware('abilities:employees.read')->name('show');
    Route::patch('/{employee}', 'update')->middleware('can:employee.update')->name('update');
    Route::get('/{employee}/family', 'familyIndex')->name('family.index');
    Route::post('/{employee}/family', 'familyStore')->middleware('can:employee.update')->name('family.store');
    Route::patch('/{employee}/family/{familyMember}', 'familyUpdate')->middleware('can:employee.update')->name('family.update');
    Route::get('/{employee}/assignments', 'assignmentIndex')->name('assignments.index');
    Route::post('/{employee}/assignments', 'assignmentStore')->middleware('can:employee.mutate')->name('assignments.store');
    // Tambahan dokumen (belum ada di docs/08): riwayat gaji pokok berbasis effective date.
    Route::get('/{employee}/salaries', 'salaryIndex')->middleware('can:employee.update')->name('salaries.index');
    Route::post('/{employee}/salaries', 'salaryStore')->middleware('can:employee.update')->name('salaries.store');
    Route::get('/{employee}/supervisor', 'supervisor')->name('supervisor');
});
