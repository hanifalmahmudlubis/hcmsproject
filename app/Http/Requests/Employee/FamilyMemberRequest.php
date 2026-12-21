<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Enums\EducationLevel;
use App\Domain\Employee\Enums\FamilyRelation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FamilyMemberRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'relation' => [$required, Rule::enum(FamilyRelation::class)],
            'name' => [$required, 'string', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'is_dependent' => ['sometimes', 'boolean'],
            'education_level' => ['nullable', Rule::enum(EducationLevel::class)],
            'is_married' => ['sometimes', 'boolean'],
            'is_working' => ['sometimes', 'boolean'],
        ];
    }
}
