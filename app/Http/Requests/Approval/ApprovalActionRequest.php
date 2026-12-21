<?php

declare(strict_types=1);

namespace App\Http\Requests\Approval;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body approve/reject/return/cancel: note (wajib untuk reject/return), step = sequence yang dilihat approver.
 * step dikirim ulang ke ApprovalService::act() sebagai expectedStep → klik ganda = 409.
 */
class ApprovalActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi: ApprovalRequestPolicy (404) + ApprovalService (403/409)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'note' => [Rule::requiredIf(fn () => $this->routeIs('*.reject', '*.return')), 'nullable', 'string', 'max:2000'],
            'step' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function note(): ?string
    {
        return $this->validated('note');
    }

    public function step(): ?int
    {
        $step = $this->validated('step');

        return $step === null ? null : (int) $step;
    }
}
