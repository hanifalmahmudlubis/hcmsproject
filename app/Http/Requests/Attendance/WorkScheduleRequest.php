<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

/** Jadwal kerja: hari ISO 1 (Senin)–7 (Minggu); jam pulang < jam masuk = shift malam. */
class WorkScheduleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'work_days' => [$required, 'array', 'min:1', 'max:7'],
            'work_days.*' => ['integer', 'between:1,7', 'distinct'],
            'start_time' => [$required, 'date_format:H:i'],
            'end_time' => [$required, 'date_format:H:i', 'different:start_time'],
            'late_tolerance_min' => [$required, 'integer', 'min:0', 'max:240'],
        ];
    }

    /** @return array<string, mixed> */
    public function schedule(): array
    {
        $data = $this->validated();
        if (isset($data['work_days'])) {
            $data['work_days'] = collect($data['work_days'])->map(fn ($d) => (int) $d)->sort()->values()->all();
        }

        return $data;
    }
}
