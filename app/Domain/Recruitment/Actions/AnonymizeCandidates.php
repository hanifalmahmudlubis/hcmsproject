<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Actions;

use App\Domain\Recruitment\Models\Candidate;
use Illuminate\Support\Facades\Storage;

/**
 * Retensi PDP (FR-REC-05). Layak: punya lamaran dan semuanya REJECTED/WITHDRAWN atau ACTIVE pada lowongan yang
 * sudah ditutup, dengan aktivitas terakhir lebih lama dari retention_days. Lamaran HIRED menahan kandidat
 * (datanya sudah jadi data karyawan; keputusan retensi kandidat-HIRED menunggu legal). Idempotent.
 */
class AnonymizeCandidates
{
    public const DOMAIN = '@anonymized.invalid';

    public function handle(?int $days = null): int
    {
        $cutoff = now()->subDays($days ?? config('hcms.recruitment.retention_days'));
        $disk = Storage::disk(config('hcms.attendance.photo_disk'));
        $count = 0;

        Candidate::query()->where('email', 'not like', '%'.self::DOMAIN)->whereHas('applications')
            ->whereDoesntHave('applications', fn ($app) => $app->where(fn ($q) => $q->where('status', 'HIRED')
                ->orWhere(fn ($q) => $q->where('status', 'ACTIVE')->whereHas('posting', fn ($p) => $p->where(fn ($d) => $d->whereNull('close_date')->orWhere('close_date', '>=', $cutoff->toDateString()))))
                ->orWhere(fn ($q) => $q->whereIn('status', ['REJECTED', 'WITHDRAWN'])->where('updated_at', '>', $cutoff))))
            ->chunkById(100, function ($candidates) use ($disk, &$count) {
                foreach ($candidates as $candidate) {
                    if ($candidate->cv_path) {
                        $disk->delete($candidate->cv_path);
                    }
                    $candidate->forceFill([
                        'name' => 'Kandidat Dianonimkan', 'email' => 'anon-'.hash('sha256', $candidate->id.'|'.config('app.key')).self::DOMAIN,
                        'phone' => null, 'cv_path' => null, 'retention_until' => now()->toDateString(),
                    ])->save();
                    $candidate->applications()->update(['notes' => null]);
                    $count++;
                }
            });

        return $count;
    }
}
