<?php

use App\Http\Controllers\NotImplementedController;
use Illuminate\Support\Facades\Route;

// Employee & Organization — docs/08 §3 (Tahap 1: stub 501).
Route::get('/employees', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.view')->name('employees.index');
Route::post('/employees', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.create')->name('employees.store');
// TODO(Tahap 2): "/ self" (docs/08) — karyawan melihat datanya sendiri via EmployeePolicy::view.
Route::get('/employees/{employee}', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.view')->name('employees.show');
Route::patch('/employees/{employee}', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.update')->name('employees.update');
Route::get('/employees/{employee}/family', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.update')->name('employees.family.index');
Route::post('/employees/{employee}/family', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.update')->name('employees.family.store');
Route::patch('/employees/{employee}/family/{familyMember}', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.update')->name('employees.family.update');
Route::post('/employees/{employee}/assignments', NotImplementedController::class)->defaults('feature', 'employee')->middleware('can:employee.mutate')->name('employees.assignments.store');
// docs/08: tanpa permission khusus (hasil resolver). TODO(Tahap 2): batasi scope via policy.
Route::get('/employees/{employee}/supervisor', NotImplementedController::class)->defaults('feature', 'organization')->name('employees.supervisor');
