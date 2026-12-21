<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use App\Domain\Organization\Enums\AssignmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignmentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Jabatan dirujuk via kode unik (positions belum punya public_id).
            'position' => ['required', 'string', Rule::exists('positions', 'code')->whereNull('deleted_at')],
            'type' => ['sometimes', Rule::enum(AssignmentType::class)],
            'is_primary' => ['sometimes', 'boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ];
    }
}
