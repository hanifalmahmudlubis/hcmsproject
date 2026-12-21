<?php

declare(strict_types=1);

namespace App\Http\Requests\Payroll;

use App\Domain\Payroll\Enums\PayrollComponentKind;
use App\Domain\Payroll\Models\PayrollComponent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** calculator_class sengaja tidak ada di rules: tidak bisa diisi user. */
class PayrollComponentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $component = $this->route('component');

        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_]+$/',
                Rule::unique('payroll_components', 'code')->ignore($component instanceof PayrollComponent ? $component->id : null)],
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::enum(PayrollComponentKind::class)],
            // Tidak dikirim → default kolom DB (create) / tidak berubah (update). Form web mengirim hidden 0.
            'is_taxable' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
