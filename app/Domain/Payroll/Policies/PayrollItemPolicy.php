<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Policies;

use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Models\PayrollItem;
use App\Models\User;

/** Slip gaji: pemilik hanya setelah PUBLISHED (FR-PAY-06); petugas payroll via payroll.view. Lainnya ditolak. */
class PayrollItemPolicy
{
    public function view(User $user, PayrollItem $item): bool
    {
        // Slip BOD hanya untuk approver payroll (docs/09 §3).
        if ($user->can('payroll.view') && (! self::isBod($item) || $user->can('payroll.lock'))) {
            return true;
        }

        return $item->employee->user_id === $user->id
            && $item->run->status === PayrollRunStatus::PUBLISHED;
    }

    public static function isBod(PayrollItem $item): bool
    {
        return ($item->calculation_snapshot['input']['position']['bod_level'] ?? null) !== null;
    }
}
