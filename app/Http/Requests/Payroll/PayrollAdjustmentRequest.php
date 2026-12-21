<?php

declare(strict_types=1);

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollAdjustmentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', 'exists:employees,public_id'],
            'target_period_id' => ['required', 'uuid', 'exists:payroll_periods,public_id'],
            // Hanya komponen aktif EARNING/DEDUCTION: komponen nonaktif tidak ikut ditulis ke slip.
            'component' => ['required', 'string', Rule::exists('payroll_components', 'code')->where('is_active', true)->whereIn('kind', ['EARNING', 'DEDUCTION'])],
            'amount' => ['required', 'integer', 'not_in:0', 'between:-1000000000000,1000000000000'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
