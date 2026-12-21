<?php

declare(strict_types=1);

namespace App\Http\Resources\Employee;

use App\Domain\Employee\Models\EmployeeSalary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmployeeSalary */
class SalaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'basic_salary' => $this->basic_salary,
            'effective_from' => $this->effective_from->toDateString(),
            'reason' => $this->reason,
        ];
    }
}
