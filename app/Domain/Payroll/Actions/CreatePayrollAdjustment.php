<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Koreksi bertanda untuk periode target (docs/05 §2). Periode yang run reguler-nya sudah dikunci ditolak. */
class CreatePayrollAdjustment
{
    /** @param array{employee_id: string, target_period_id: string, component: string, amount: int, reason: string} $data */
    public function handle(array $data, User $actor): PayrollAdjustment
    {
        return DB::transaction(function () use ($data, $actor) {
            $period = PayrollPeriod::query()->where('public_id', $data['target_period_id'])->lockForUpdate()->firstOrFail();
            $locked = $period->runs()->where('type', PayrollRunType::REGULAR)->whereIn('status', ['LOCKED', 'PUBLISHED'])->exists();
            if ($locked) {
                throw DomainError::conflict('PAYROLL_PERIOD_LOCKED', __('Run reguler periode :m/:y sudah dikunci; pilih periode berikutnya.', ['m' => $period->month, 'y' => $period->year]));
            }

            $adjustment = PayrollAdjustment::query()->create([
                'employee_id' => $this->targetEmployeeId($data['employee_id'], $actor),
                'target_period_id' => $period->id,
                'component_id' => PayrollComponent::query()->where('code', $data['component'])->value('id'),
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'created_by' => $actor->id,
            ]);
            activity()->performedOn($adjustment)->causedBy($actor)->event('payroll.adjustment_created')
                ->withProperties(['component' => $data['component'], 'amount' => $data['amount'], 'period' => "{$period->year}-{$period->month}"])
                ->log('payroll.adjustment_created');

            return $adjustment;
        });
    }

    private function targetEmployeeId(string $publicId, User $actor): int
    {
        $employee = Employee::query()->where('public_id', $publicId)->firstOrFail(['id', 'user_id']);
        if ($employee->user_id === $actor->id) {
            throw new DomainError('PAYROLL_SELF_ENTRY', __('Anda tidak dapat membuat entri payroll untuk diri sendiri.'), 403);
        }

        return $employee->id;
    }
}
