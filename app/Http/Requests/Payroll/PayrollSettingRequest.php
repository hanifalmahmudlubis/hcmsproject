<?php

declare(strict_types=1);

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;

class PayrollSettingRequest extends FormRequest
{
    public const KEYS = ['bpjs', 'allowance', 'tukin', 'overtime', 'tax'];

    protected function prepareForValidation(): void
    {
        // Form web mengirim JSON sebagai teks; JSON tak valid dibiarkan string → gagal rule 'array'.
        if (is_string($value = $this->input('value'))) {
            $decoded = json_decode($value, true);
            $this->merge(['value' => is_array($decoded) && ! array_is_list($decoded) ? $decoded : $value]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'in:'.implode(',', self::KEYS)],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'value' => ['required', 'array', fn ($attr, $v, $fail) => is_array($v) && array_is_list($v) ? $fail(__('Nilai harus berupa objek JSON.')) : null],
        ];
    }

    public function messages(): array
    {
        return ['value.array' => __('Nilai harus berupa objek JSON.')];
    }
}
