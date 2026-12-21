<?php

declare(strict_types=1);

namespace App\Domain\Employee\Policies;

use App\Domain\Employee\Models\Employee;
use App\Models\User;

/**
 * Kerangka Tahap 1 — default deny. Scope data (atasan hanya melihat timnya) menyusul di Tahap 2.
 */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employee.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id || $user->can('employee.view');
    }

    public function create(User $user): bool
    {
        return $user->can('employee.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can('employee.update');
    }

    public function import(User $user): bool
    {
        return $user->can('employee.import');
    }

    public function mutate(User $user, Employee $employee): bool
    {
        return $user->can('employee.mutate');
    }
}
