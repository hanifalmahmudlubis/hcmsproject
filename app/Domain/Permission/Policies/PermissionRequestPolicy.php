<?php

declare(strict_types=1);

namespace App\Domain\Permission\Policies;

use App\Domain\Permission\Models\PermissionRequest;
use App\Models\User;

/**
 * Kerangka (Tahap 1): default deny. Pemilik melihat datanya sendiri; scope tim (resolver atasan)
 * dan aksi update/cancel ditambahkan di tahap modulnya.
 */
class PermissionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null;
    }

    public function view(User $user, PermissionRequest $model): bool
    {
        return $user->employee?->id === $model->employee_id;
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }
}
