<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Policies;

use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;

/**
 * Kerangka (Tahap 1): default deny. Pemilik melihat datanya sendiri; scope tim (resolver atasan)
 * dan aksi update/cancel ditambahkan di tahap modulnya.
 */
class OvertimeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('overtime.view');
    }

    public function view(User $user, OvertimeRequest $model): bool
    {
        return $user->employee?->id === $model->employee_id || $user->can('overtime.manage');
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }
}
