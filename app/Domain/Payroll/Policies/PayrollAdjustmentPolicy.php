<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Policies;

use App\Models\User;

/** Kerangka Tahap 1: default deny; method yang tidak didefinisikan = ditolak. */
class PayrollAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.manage');
    }
}
