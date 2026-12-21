<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\WorkLocation;
use App\Models\User;

/** Kerangka (Tahap 1): master data dikelola oleh pemegang attendance.manage. */
class WorkLocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function view(User $user, WorkLocation $model): bool
    {
        return $user->can('attendance.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function update(User $user, WorkLocation $model): bool
    {
        return $user->can('attendance.manage');
    }

    public function delete(User $user, WorkLocation $model): bool
    {
        return $user->can('attendance.manage');
    }
}
