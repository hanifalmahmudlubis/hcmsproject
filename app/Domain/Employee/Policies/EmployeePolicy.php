<?php

declare(strict_types=1);

namespace App\Domain\Employee\Policies;

use App\Domain\Employee\Models\Employee;
use App\Models\User;

/**
 * Default deny. Detail dibatasi scope data Employee::visibleTo (docs/09 §3) — mencegah IDOR.
 */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employee.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id
            || ($user->can('employee.view') && Employee::query()->visibleTo($user)->whereKey($employee->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->can('employee.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        // Pemisahan tugas: HR tidak mengubah data (gaji, rekening) miliknya sendiri.
        return $user->can('employee.update') && $employee->user_id !== $user->id && $this->view($user, $employee);
    }

    /** Data keluarga (FR-EMP-05): HR pengelola, atau karyawan melihat keluarganya sendiri. */
    public function viewFamily(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id || $this->update($user, $employee);
    }

    /** Gaji hanya HR pengelola data karyawan — manajer/BOD tidak melihat gaji bawahan. */
    public function viewSalary(User $user, Employee $employee): bool
    {
        return $this->update($user, $employee);
    }

    public function import(User $user): bool
    {
        return $user->can('employee.import');
    }

    public function mutate(User $user, Employee $employee): bool
    {
        return $user->can('employee.mutate') && $this->view($user, $employee);
    }
}
