<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Jobs;

use App\Domain\Payroll\Actions\GeneratePayslipPdf;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Notifications\PayslipPublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Dibuat setelah run PUBLISHED (docs/05 §6): PDF slip + notifikasi in-app ke karyawan. */
class GeneratePayslip implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $itemId) {}

    public function handle(GeneratePayslipPdf $generate): void
    {
        $item = PayrollItem::query()->with('employee.user', 'run.period')->find($this->itemId);
        if ($item === null) {
            return;
        }
        $generate->handle($item);
        $item->employee->user?->notify(new PayslipPublished($item));
    }
}
