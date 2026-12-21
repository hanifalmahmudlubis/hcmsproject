<?php

declare(strict_types=1);

namespace App\Http\Requests\Announcement;

use Illuminate\Foundation\Http\FormRequest;

class AnnouncementRequest extends FormRequest
{
    /** Form web mengirim audience sebagai teks/checkbox; normalisasi ke array. */
    protected function prepareForValidation(): void
    {
        if ($this->has('audience_present') && ! $this->has('audience')) {
            $this->merge(['audience' => []]); // form web: tidak ada pilihan = semua karyawan
        }
        if ($this->has('is_pinned')) {
            $this->merge(['is_pinned' => $this->boolean('is_pinned')]);
        }
        foreach (['publish_at', 'expire_at'] as $f) {
            if ($this->has($f) && $this->input($f) === '') {
                $this->merge([$f => null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'title' => [$req, 'string', 'max:200'],
            'body_html' => [$req, 'string', 'max:20000'],
            'is_pinned' => ['sometimes', 'boolean'],
            'publish_at' => ['sometimes', 'nullable', 'date'],
            'expire_at' => ['sometimes', 'nullable', 'date', 'after:publish_at'],
            'audience' => ['sometimes', 'nullable', 'array'],
            'audience.units' => ['nullable', 'array'],
            'audience.units.*' => ['string', 'exists:org_units,code'],
            'audience.bod_levels' => ['nullable', 'array'],
            'audience.bod_levels.*' => ['integer', 'between:0,4'],
        ];
    }
}
