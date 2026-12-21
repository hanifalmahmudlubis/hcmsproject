<?php

declare(strict_types=1);

namespace App\Http\Requests\Approval;

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** delegatee_id = public_id user aktif selain diri sendiri; request_type kosong = semua jenis. */
class DelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // setiap user boleh mendelegasikan miliknya sendiri
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'delegatee_id' => ['bail', 'required', 'uuid', Rule::exists('users', 'public_id')->where('is_active', true),
                Rule::notIn([$this->user()->public_id])],
            'request_type' => ['nullable', Rule::enum(ApprovalRequestType::class)],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['delegatee_id.not_in' => __('Tidak dapat mendelegasikan ke diri sendiri.')];
    }

    /** @return array{delegatee_id: int, request_type: ?string, start_date: string, end_date: string} */
    public function delegationData(): array
    {
        return [
            'delegatee_id' => User::query()->where('public_id', $this->validated('delegatee_id'))->value('id'),
            'request_type' => $this->validated('request_type') ?: null,
            'start_date' => $this->validated('start_date'),
            'end_date' => $this->validated('end_date'),
        ];
    }
}
