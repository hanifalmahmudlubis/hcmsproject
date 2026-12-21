<?php

declare(strict_types=1);

namespace App\Http\Requests\Recruitment;

use App\Domain\Employee\Enums\EmploymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HireRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'join_date' => ['required', 'date_format:Y-m-d'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'employee_number' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_number')],
        ];
    }
}
