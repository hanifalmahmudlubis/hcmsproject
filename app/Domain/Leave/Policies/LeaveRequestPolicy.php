<?php

declare(strict_types=1);

namespace App\Domain\Leave\Policies;

use App\Domain\Leave\Models\LeaveRequest;
use App\Models\User;

/**
 * Kerangka (Tahap 1): default deny. Pemilik melihat datanya sendiri; scope tim (resolver atasan)
 * dan aksi update/cancel ditambahkan di tahap modulnya.
 */
class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('leave.view');
    }

    public function view(User $user, LeaveRequest $model): bool
    {
        return $user->employee?->id === $model->employee_id || $user->can('leave.manage');
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }
}
