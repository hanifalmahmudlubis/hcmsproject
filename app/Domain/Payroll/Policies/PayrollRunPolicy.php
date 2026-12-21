<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Policies;

use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;

/** Kerangka Tahap 1: default deny; method yang tidak didefinisikan = ditolak. */
class PayrollRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.view');
    }

    public function view(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.view');
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.manage');
    }

    /** Hitung (ulang) & review. */
    public function manage(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.manage');
    }

    /** REVIEWED → CALCULATED: petugas (perbaikan) atau approver (menolak sebelum kunci). */
    public function reopen(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.manage') || $user->can('payroll.lock');
    }

    public function lock(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.lock');
    }

    public function publish(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.publish');
    }

    public function export(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.export');
    }
}
