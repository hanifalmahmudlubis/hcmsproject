<?php

declare(strict_types=1);

namespace App\Http\Requests\System;

use App\Support\Rbac;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah role user. Role `integration` hanya untuk user layanan (Token API). Otorisasi: can:system.configure di route. */
class UserAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in(array_diff(array_keys(Rbac::roles()), ['integration']))],
        ];
    }
}
