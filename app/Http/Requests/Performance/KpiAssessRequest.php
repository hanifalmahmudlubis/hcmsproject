<?php

declare(strict_types=1);

namespace App\Http\Requests\Performance;

use Illuminate\Foundation\Http\FormRequest;

/** Realisasi per KPI, urut sesuai nomor item. */
class KpiAssessRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'actuals' => ['required', 'array', 'min:1', 'max:20'],
            'actuals.*' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999999'],
        ];
    }
}
