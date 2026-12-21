<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollAdjustment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollAdjustment */
class PayrollAdjustmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'employee_number' => $this->employee->employee_number, 'full_name' => $this->employee->full_name],
            'target_period' => ['id' => $this->targetPeriod->public_id, 'year' => $this->targetPeriod->year, 'month' => $this->targetPeriod->month],
            'component' => $this->component->code,
            'amount' => $this->amount,
            'reason' => $this->reason,
            'created_by' => $this->creator?->name,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
