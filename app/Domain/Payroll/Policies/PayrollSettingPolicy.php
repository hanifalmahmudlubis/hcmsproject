<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Policies;

use App\Models\User;

/** Kerangka Tahap 1: default deny; method yang tidak didefinisikan = ditolak. */
class PayrollSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.configure');
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.configure');
    }
}
