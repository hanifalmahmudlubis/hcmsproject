<?php

declare(strict_types=1);

namespace App\Http\Requests\Performance;

use App\Domain\Performance\Enums\KpiPolarity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Daftar KPI. Total bobot = 100 diperiksa di PerformanceService (422 KPI_WEIGHT_INVALID). */
class KpiTargetsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.weight' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:100'],
            'items.*.target' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999999999'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.polarity' => ['required', Rule::enum(KpiPolarity::class)],
        ];
    }

    /** Web: baris kosong (nama kosong) diabaikan. */
    protected function prepareForValidation(): void
    {
        if (! $this->expectsJson()) {
            $this->merge(['items' => array_values(array_filter((array) $this->input('items'), fn ($i) => filled($i['name'] ?? null)))]);
        }
    }
}
