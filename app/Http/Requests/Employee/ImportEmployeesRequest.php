<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

/** Otorisasi: middleware can:employee.import di route. Batas baris (5000) dicek saat parsing. */
class ImportEmployeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:2048', 'extensions:csv', 'mimes:csv,txt']];
    }
}
