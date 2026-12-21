<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Check-in/out: koordinat & akurasi dari device; waktu SELALU jam server (rules/attendance.md). */
class RecordAttendanceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100000'],
            // Wajib/tidaknya foto diputuskan RecordAttendance (config hcms.attendance.photo_required).
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => __('Lokasi GPS belum didapat. Izinkan akses lokasi lalu coba lagi.'),
            'longitude.required' => __('Lokasi GPS belum didapat. Izinkan akses lokasi lalu coba lagi.'),
            'accuracy.required' => __('Lokasi GPS belum didapat. Izinkan akses lokasi lalu coba lagi.'),
        ];
    }

    /** @return array{latitude: float, longitude: float, accuracy: float, note: ?string, photo: ?UploadedFile} */
    public function attendanceInput(): array
    {
        $v = $this->validated();

        return [
            'latitude' => (float) $v['latitude'], 'longitude' => (float) $v['longitude'], 'accuracy' => (float) $v['accuracy'],
            'note' => $v['note'] ?? null, 'photo' => $this->file('photo'),
        ];
    }
}
