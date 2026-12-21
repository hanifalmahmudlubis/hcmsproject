<?php

declare(strict_types=1);

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;

class EmployeeLoanRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', 'exists:employees,public_id'],
            'principal' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'installment' => ['required', 'integer', 'min:1', 'lte:principal'],
            'start_period_id' => ['required', 'uuid', 'exists:payroll_periods,public_id'],
        ];
    }
}
