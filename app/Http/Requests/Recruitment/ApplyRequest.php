<?php

declare(strict_types=1);

namespace App\Http\Requests\Recruitment;

use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Services\ApplyFormToken;
use Illuminate\Foundation\Http\FormRequest;

class ApplyRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var JobPosting $posting */
        $posting = $this->route('jobPosting');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            // mimetypes = dibaca dari ISI file (bukan ekstensi/header klien); 5 MB.
            'cv' => ['required', 'file', 'mimetypes:application/pdf', 'max:5120'],
            'consent' => ['accepted'],
            'website' => ['prohibited'], // honeypot: field tersembunyi, manusia tidak mengisi
            'form_token' => ['required', 'string', fn ($a, $v, $fail) => ApplyFormToken::valid($v, $posting)
                || $fail(__('Formulir kedaluwarsa atau dikirim terlalu cepat. Muat ulang halaman lalu coba lagi.'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['consent.accepted' => __('Anda harus menyetujui pemrosesan data pribadi (UU PDP) untuk melamar.')];
    }
}
