<?php

declare(strict_types=1);

namespace App\Domain\Performance\Policies;

use App\Models\User;

/** Periode dikelola HR (performance.manage). */
class PerformancePeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('performance.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('performance.manage');
    }

    public function update(User $user): bool
    {
        return $user->can('performance.manage');
    }
}
