<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\Holiday;
use App\Models\User;

/** Kerangka (Tahap 1): master data dikelola oleh pemegang attendance.manage. Data referensi: semua user login boleh membaca. */
class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Holiday $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function update(User $user, Holiday $model): bool
    {
        return $user->can('attendance.manage');
    }

    public function delete(User $user, Holiday $model): bool
    {
        return $user->can('attendance.manage');
    }
}
