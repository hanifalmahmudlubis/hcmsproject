<?php

declare(strict_types=1);

namespace App\Http\Requests\Recruitment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobRequisitionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $req = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            // Unit & jabatan dirujuk via kode unik (belum punya public_id).
            'org_unit' => [$req, 'string', Rule::exists('org_units', 'code')->whereNull('deleted_at')],
            'position' => ['nullable', 'string', Rule::exists('positions', 'code')->whereNull('deleted_at')],
            'quantity' => [$req, 'integer', 'min:1', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
