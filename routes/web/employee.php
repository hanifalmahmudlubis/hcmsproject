<?php

use App\Http\Controllers\Web\EmployeeController;
use Illuminate\Support\Facades\Route;

// Employee (docs/10). Detail & keluarga tanpa middleware `can:` agar karyawan bisa melihat datanya sendiri;
// otorisasi di controller lewat EmployeePolicy + scope visibleTo (404 di luar scope).
Route::controller(EmployeeController::class)->group(function () {
    Route::get('/employees', 'index')->middleware('can:employee.view')->name('employees.index');
    Route::get('/employees/create', 'create')->middleware('can:employee.create')->name('employees.create');
    Route::post('/employees', 'store')->middleware('can:employee.create')->name('employees.store');
    Route::get('/employees/{employee}', 'show')->name('employees.show');
    Route::get('/employees/{employee}/edit', 'edit')->middleware('can:employee.update')->name('employees.edit');
    Route::patch('/employees/{employee}', 'update')->middleware('can:employee.update')->name('employees.update');
    Route::get('/employees/{employee}/family', 'family')->name('employees.family');
    Route::post('/employees/{employee}/family', 'familyStore')->middleware('can:employee.update')->name('employees.family.store');
    Route::patch('/employees/{employee}/family/{familyMember}', 'familyUpdate')->middleware('can:employee.update')->name('employees.family.update');
    Route::post('/employees/{employee}/assignments', 'assignmentStore')->middleware('can:employee.mutate')->name('employees.assignments.store');
    Route::post('/employees/{employee}/salaries', 'salaryStore')->middleware('can:employee.update')->name('employees.salaries.store');

    Route::get('/team', 'team')->middleware('can:team.view')->name('team.index');
});
