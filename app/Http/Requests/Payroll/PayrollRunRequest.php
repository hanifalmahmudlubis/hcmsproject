<?php

declare(strict_types=1);

namespace App\Http\Requests\Payroll;

use App\Domain\Payroll\Enums\PayrollRunType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollRunRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'period_id' => ['required', 'uuid', 'exists:payroll_periods,public_id'],
            'type' => ['nullable', Rule::enum(PayrollRunType::class)],
        ];
    }
}
