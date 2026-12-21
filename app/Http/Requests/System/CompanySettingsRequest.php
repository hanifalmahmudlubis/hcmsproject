<?php

declare(strict_types=1);

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;

/** Otorisasi: can:system.configure di route. */
class CompanySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'short_name' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'npwp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9.\-]+$/'],
            // Hex tanpa '#'; kontras AA dengan teks putih tanggung jawab admin (docs/16).
            'primary_color' => ['required', 'string', 'regex:/^[0-9A-Fa-f]{6}$/'],
        ];
    }
}
