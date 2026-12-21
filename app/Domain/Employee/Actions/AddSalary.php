<?php

declare(strict_types=1);

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Riwayat gaji pokok berbasis effective date (FR-EMP-04): baris baru, bukan menimpa. Uang = integer rupiah. */
class AddSalary
{
    /**
     * @param  array{basic_salary: int, effective_from: string, reason?: ?string}  $data
     */
    public function handle(Employee $employee, array $data, User $actor): EmployeeSalary
    {
        return DB::transaction(function () use ($employee, $data, $actor) {
            $salary = $employee->salaries()->create($data);

            activity()->performedOn($employee)->causedBy($actor)->event('employee.salary_added')
                ->withProperties(['basic_salary' => $salary->basic_salary, 'effective_from' => $salary->effective_from->toDateString()])
                ->log('Riwayat gaji ditambahkan');

            return $salary;
        });
    }
}
