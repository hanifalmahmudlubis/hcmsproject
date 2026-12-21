<?php

declare(strict_types=1);

namespace App\Http\Requests\Recruitment;

use App\Domain\Recruitment\Actions\MoveApplicationStage;
use App\Domain\Recruitment\Enums\ApplicationStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StageRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::in([...array_column(ApplicationStage::cases(), 'value'), MoveApplicationStage::REJECT])],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
