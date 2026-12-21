<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class WorkLocationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'latitude' => [$required, 'numeric', 'between:-90,90'],
            'longitude' => [$required, 'numeric', 'between:-180,180'],
            'radius_m' => [$required, 'integer', 'min:10', 'max:100000'],
            'timezone' => [$required, 'string', 'timezone:all'], // = timezone_identifiers_list()
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
