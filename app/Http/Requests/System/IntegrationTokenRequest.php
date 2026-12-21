<?php

declare(strict_types=1);

namespace App\Http\Requests\System;

use App\Support\Rbac;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Otorisasi: can:system.configure di route. */
class IntegrationTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['required', 'string', Rule::in(Rbac::INTEGRATION_ABILITIES)],
            'expires_in_days' => ['nullable', 'integer', 'between:1,365'],
        ];
    }

    public function days(): int
    {
        return (int) ($this->validated('expires_in_days') ?? config('hcms.system.integration_token_days'));
    }
}
