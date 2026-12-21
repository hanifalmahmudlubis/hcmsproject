<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Policies;

use App\Domain\Employee\Models\Employee;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;

/** Lihat: pemilik, atasan dalam scope, atau HR (Employee::visibleTo mencakup ketiganya). Batal: hanya pemilik. */
class OvertimeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('overtime.view');
    }

    public function view(User $user, OvertimeRequest $model): bool
    {
        return $user->employee?->id === $model->employee_id
            || Employee::query()->visibleTo($user)->whereKey($model->employee_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }

    public function cancel(User $user, OvertimeRequest $model): bool
    {
        return $user->employee !== null && $user->employee->id === $model->employee_id;
    }
}
