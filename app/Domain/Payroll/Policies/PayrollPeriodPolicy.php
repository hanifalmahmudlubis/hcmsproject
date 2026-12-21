<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Policies;

use App\Domain\Payroll\Models\PayrollPeriod;
use App\Models\User;

/** Kerangka Tahap 1: default deny; method yang tidak didefinisikan = ditolak. */
class PayrollPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.view');
    }

    public function view(User $user, PayrollPeriod $period): bool
    {
        return $user->can('payroll.view');
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.manage');
    }
}
