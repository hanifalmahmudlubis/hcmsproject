<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Enums\PayrollRunStatus as S;
use App\Domain\Payroll\Jobs\CalculatePayrollRun;
use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Support\Exceptions\DomainError;

/**
 * Validasi state lebih awal agar klien langsung dapat 409 (bukan job gagal diam-diam),
 * lalu dispatch job. Job tetap memvalidasi ulang di bawah row lock (sumber kebenaran).
 */
class QueuePayrollCalculation
{
    public function handle(PayrollRun $run, User $actor): void
    {
        if ($run->status->isImmutable()) {
            throw DomainError::conflict('PAYROLL_RUN_LOCKED', __('Run payroll sudah dikunci dan tidak bisa diubah.'));
        }
        if (! in_array($run->status, [S::DRAFT, S::CALCULATED], true)) {
            throw DomainError::conflict('PAYROLL_RUN_INVALID_STATE', __('Aksi tidak valid untuk status run :s.', ['s' => $run->status->value]));
        }

        CalculatePayrollRun::dispatch($run->id, $actor->id);
    }
}
