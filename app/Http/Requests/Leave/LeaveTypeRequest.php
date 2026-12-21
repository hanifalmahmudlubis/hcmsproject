<?php

declare(strict_types=1);

namespace App\Http\Requests\Leave;

use App\Domain\Leave\Models\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Checkbox tak terkirim saat tidak dicentang.
        $this->merge(['deducts_balance' => $this->boolean('deducts_balance'), 'is_paid' => $this->boolean('is_paid')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->route('leaveType');

        return [
            // Kode unik termasuk yang sudah dihapus (constraint DB).
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_]+$/', Rule::unique('leave_types', 'code')->ignore($type instanceof LeaveType ? $type->id : null)],
            'name' => ['required', 'string', 'max:255'],
            'annual_quota' => ['nullable', 'integer', 'min:0', 'max:365'],
            'deducts_balance' => ['boolean'],
            'requires_attachment_after_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'is_paid' => ['boolean'],
            'max_days_per_request' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
