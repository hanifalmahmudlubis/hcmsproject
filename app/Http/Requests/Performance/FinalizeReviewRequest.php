<?php

declare(strict_types=1);

namespace App\Http\Requests\Performance;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['final_score' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:120']];
    }
}
