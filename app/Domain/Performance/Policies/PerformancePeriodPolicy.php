<?php

declare(strict_types=1);

namespace App\Domain\Performance\Policies;

use App\Models\User;

/** Kerangka Tahap 1: default deny; method yang tidak didefinisikan = ditolak. */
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
}
