<?php

declare(strict_types=1);

namespace App\Http\Requests\Approval;

use App\Domain\Approval\Enums\ApproverType;
use App\Domain\Approval\Rules\ValidCondition;
use App\Domain\Organization\Enums\BodLevel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

/**
 * Ganti seluruh step flow. condition: objek JSON (API) atau string JSON dari textarea (web).
 * approver_value: DIRECT_SUPERIOR kosong; SUPERIOR_AT_LEVEL level BOD 0–4; ROLE nama role; USER public_id user aktif.
 * Otorisasi: middleware can:approval.flow.manage di route.
 */
class ApprovalFlowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $steps = $this->input('steps');
        if (! is_array($steps)) {
            return;
        }
        foreach ($steps as $i => $step) {
            $condition = is_array($step) ? ($step['condition'] ?? null) : null;
            if (is_string($condition)) {
                $trimmed = trim($condition);
                $decoded = $trimmed === '' ? null : json_decode($trimmed, true);
                // JSON rusak → biarkan string agar rule ValidCondition menolak
                $steps[$i]['condition'] = $trimmed === '' || $decoded !== null ? $decoded : $condition;
            }
            if (is_array($step) && ($step['approver_value'] ?? null) === '') {
                $steps[$i]['approver_value'] = null;
            }
        }
        $this->merge(['steps' => $steps]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'steps' => ['required', 'array', 'min:1', 'max:20'],
            'steps.*.sequence' => ['required', 'integer', 'between:1,999', 'distinct'],
            'steps.*.name' => ['required', 'string', 'max:255'],
            'steps.*.approver_type' => ['required', Rule::enum(ApproverType::class)],
            'steps.*.approver_value' => ['nullable', 'string', 'max:50'],
            'steps.*.condition' => ['nullable', new ValidCondition],
            'steps.*.sla_hours' => ['nullable', 'integer', 'between:1,720'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('steps') as $i => $step) {
                $value = is_array($step) ? ($step['approver_value'] ?? null) : null;
                $ok = match (is_array($step) ? ApproverType::tryFrom((string) ($step['approver_type'] ?? '')) : null) {
                    ApproverType::DIRECT_SUPERIOR => $value === null,
                    ApproverType::SUPERIOR_AT_LEVEL => is_string($value) && ctype_digit($value) && BodLevel::tryFrom((int) $value) !== null,
                    ApproverType::ROLE => is_string($value) && Role::query()->where('name', $value)->whereNotIn('name', ['employee', 'integration'])->exists(), // bukan role approver
                    ApproverType::USER => is_string($value) && Str::isUuid($value) && User::query()->where('public_id', $value)->where('is_active', true)->exists(),
                    null => true, // sudah ditolak rule enum
                };
                if (! $ok) {
                    $validator->errors()->add("steps.$i.approver_value", __('Nilai approver tidak sesuai tipe approver.'));
                }
            }
        }];
    }
}
