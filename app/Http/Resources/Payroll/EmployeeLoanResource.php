<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\EmployeeLoan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmployeeLoan */
class EmployeeLoanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'employee_number' => $this->employee->employee_number, 'full_name' => $this->employee->full_name],
            'principal' => $this->principal,
            'installment' => $this->installment,
            'remaining' => $this->remaining,
            'start_period' => ['id' => $this->startPeriod->public_id, 'year' => $this->startPeriod->year, 'month' => $this->startPeriod->month],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
