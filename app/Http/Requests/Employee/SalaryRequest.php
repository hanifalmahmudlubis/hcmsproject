<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SalaryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'basic_salary' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'effective_from' => ['required', 'date', Rule::unique('employee_salaries')
                ->where('employee_id', Str::isUuid((string) $this->route('employee')) ? Employee::query()->where('public_id', $this->route('employee'))->value('id') : null)],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
