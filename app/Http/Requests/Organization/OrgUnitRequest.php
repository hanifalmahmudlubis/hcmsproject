<?php

declare(strict_types=1);

namespace App\Http\Requests\Organization;

use App\Domain\Organization\Models\OrgUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST = semua field wajib; PATCH = parsial. Otorisasi: middleware can:org.manage di route. */
class OrgUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $unit = $this->route('orgUnit');
        if ($unit instanceof OrgUnit && ! $this->has('effective_from')) {
            $this->merge(['effective_from' => $unit->effective_from->toDateString()]); // agar after_or_equal effective_to tetap tervalidasi
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $unit = $this->route('orgUnit');

        return [
            'code' => [$req, 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('org_units', 'code')->ignore($unit instanceof OrgUnit ? $unit->id : null)],
            'name' => [$req, 'string', 'max:255'],
            'level_name' => [$req, 'string', 'max:50'],
            'parent_code' => ['sometimes', 'nullable', 'string', Rule::exists('org_units', 'code')->whereNull('deleted_at')],
            'effective_from' => [$req, 'date_format:Y-m-d'],
            'effective_to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
        ];
    }
}
