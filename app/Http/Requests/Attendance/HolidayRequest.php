<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use App\Domain\Attendance\Enums\HolidayType;
use App\Domain\Attendance\Models\Holiday;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HolidayRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $holiday = $this->route('holiday');

        return [
            'date' => [$required, 'date_format:Y-m-d', Rule::unique('holidays', 'date')->ignore($holiday instanceof Holiday ? $holiday->id : null)],
            'name' => [$required, 'string', 'max:255'],
            'type' => [$required, Rule::enum(HolidayType::class)],
        ];
    }
}
