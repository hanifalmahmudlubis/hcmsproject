<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Jobs;

use App\Domain\Payroll\Models\PayrollRun;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Kalkulasi run di queue (docs/08: POST calculate → 202). Satu run tidak dihitung paralel (lock baris run). */
class CalculatePayrollRun implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public function __construct(public readonly int $runId, public readonly ?int $actorId = null) {}

    public function handle(PayrollRunService $service): void
    {
        $service->calculate(PayrollRun::query()->findOrFail($this->runId), $this->actorId ? User::query()->find($this->actorId) : null);
    }
}
