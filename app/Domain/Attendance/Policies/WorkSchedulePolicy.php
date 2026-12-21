<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\WorkSchedule;
use App\Models\User;

/** Kerangka (Tahap 1): master data dikelola oleh pemegang attendance.manage. */
class WorkSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function view(User $user, WorkSchedule $model): bool
    {
        return $user->can('attendance.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function update(User $user, WorkSchedule $model): bool
    {
        return $user->can('attendance.manage');
    }

    public function delete(User $user, WorkSchedule $model): bool
    {
        return $user->can('attendance.manage');
    }
}
