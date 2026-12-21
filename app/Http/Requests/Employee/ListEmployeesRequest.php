<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter allowlist daftar karyawan (FR-EMP-09): ?filter[search|org_unit|bod_level|status]=…&per_page=… */
class ListEmployeesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:search,org_unit,bod_level,status'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'filter.org_unit' => ['nullable', 'string', 'max:30'],
            'filter.bod_level' => ['nullable', 'integer', 'between:0,4'],
            'filter.status' => ['nullable', Rule::enum(EmployeeStatus::class)],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{search?: ?string, org_unit?: ?string, bod_level?: int|string|null, status?: ?string}
     */
    public function filters(): array
    {
        return $this->validated('filter', []);
    }
}
