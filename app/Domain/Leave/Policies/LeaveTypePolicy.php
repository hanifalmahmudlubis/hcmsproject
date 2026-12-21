<?php

declare(strict_types=1);

namespace App\Domain\Leave\Policies;

use App\Domain\Leave\Models\LeaveType;
use App\Models\User;

/** Kerangka (Tahap 1): master data dikelola oleh pemegang leave.manage. Data referensi: semua user login boleh membaca. */
class LeaveTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LeaveType $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('leave.manage');
    }

    public function update(User $user, LeaveType $model): bool
    {
        return $user->can('leave.manage');
    }

    public function delete(User $user, LeaveType $model): bool
    {
        return $user->can('leave.manage');
    }
}
