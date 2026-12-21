<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Services;

use App\Domain\Recruitment\Models\JobPosting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Anti-bot tanpa dependency: token terenkripsi berisi lowongan + waktu form dimuat. Dikirim balik saat apply;
 * ditolak bila terlalu cepat (bot) atau kedaluwarsa. shortcut: captcha pihak ketiga belum (butuh dependency/kunci).
 */
final class ApplyFormToken
{
    public static function issue(JobPosting $posting): string
    {
        return Crypt::encryptString($posting->public_id.'|'.now()->timestamp);
    }

    public static function valid(?string $token, JobPosting $posting): bool
    {
        try {
            [$id, $at] = explode('|', Crypt::decryptString((string) $token)) + [1 => 0];
        } catch (DecryptException) {
            return false;
        }
        $age = now()->timestamp - (int) $at;

        return $id === $posting->public_id && $age >= config('hcms.recruitment.min_fill_seconds') && $age <= config('hcms.recruitment.max_form_age_minutes') * 60;
    }
}
