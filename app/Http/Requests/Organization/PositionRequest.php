<?php

declare(strict_types=1);

namespace App\Http\Requests\Organization;

use App\Domain\Organization\Models\Position;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST = field inti wajib; PATCH = parsial. Otorisasi: middleware can:org.manage di route. */
class PositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $position = $this->route('position');

        return [
            'code' => [$req, 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('positions', 'code')->ignore($position instanceof Position ? $position->id : null)],
            'name' => [$req, 'string', 'max:255'],
            'org_unit_code' => [$req, 'string', Rule::exists('org_units', 'code')->whereNull('deleted_at')],
            'parent_position_code' => ['sometimes', 'nullable', 'string', Rule::exists('positions', 'code')->whereNull('deleted_at')],
            'grade_code' => ['sometimes', 'nullable', 'string', Rule::exists('grades', 'code')],
            'bod_level' => ['sometimes', 'nullable', 'integer', 'between:0,4'],
            'is_structural' => ['sometimes', 'nullable', 'boolean'],
            'overtime_eligible' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);
        if ($key !== null) {
            return $data;
        }
        // Form web: pilihan kosong = "default sesuai level" → buang agar SavePosition menentukan default.
        foreach (['is_structural', 'overtime_eligible'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                unset($data[$field]);
            }
        }
        if (isset($data['bod_level'])) {
            $data['bod_level'] = (int) $data['bod_level'];
        }

        return $data;
    }
}
