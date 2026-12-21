<?php

declare(strict_types=1);

namespace App\Http\Requests\Training;

use App\Domain\Training\Enums\TrainingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:200'],
            'provider' => ['nullable', 'string', 'max:200'],
            'type' => [$req, Rule::enum(TrainingType::class)],
            'start_date' => [$req, 'date_format:Y-m-d'],
            'end_date' => [$req, 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'cost' => ['sometimes', 'integer', 'min:0'], // rupiah
        ];
    }
}
