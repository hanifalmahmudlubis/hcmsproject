<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

/** Koreksi absen: jam lokal HH:MM (timezone lokasi kerja), minimal salah satu jam. */
class AttendanceCorrectionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('hcms.display_timezone'))->toDateString()],
            'requested_in' => ['nullable', 'date_format:H:i', 'required_without:requested_out'],
            'requested_out' => ['nullable', 'date_format:H:i', 'required_without:requested_in'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
