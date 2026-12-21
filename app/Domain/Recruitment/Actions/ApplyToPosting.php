<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Actions;

use App\Domain\Recruitment\Models\Candidate;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\JobPosting;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Lamaran publik (FR-REC-02/03): kandidat di-dedup per email (lowercase); satu lamaran per lowongan. */
class ApplyToPosting
{
    /** @param array{name: string, email: string, phone: string|null} $data */
    public function handle(JobPosting $posting, array $data, UploadedFile $cv): JobApplication
    {
        $disk = config('hcms.attendance.photo_disk');
        $path = $cv->storeAs('candidate-cv', Str::random(40).'.pdf', $disk); // nama acak, disk privat; mime sudah divalidasi dari isi

        try {
            return DB::transaction(function () use ($posting, $data, $path, $disk) {
                $email = Str::lower($data['email']);
                $candidate = Candidate::query()->whereRaw('lower(email) = ?', [$email])->lockForUpdate()->first() ?? new Candidate;
                if ($candidate->exists && $candidate->applications()->where('posting_id', $posting->id)->exists()) {
                    throw DomainError::conflict('ALREADY_APPLIED', __('Anda sudah melamar lowongan ini.'));
                }
                $old = $candidate->cv_path;
                $candidate->fill(['name' => $data['name'], 'email' => $email, 'phone' => $data['phone'] ?? null, 'cv_path' => $path, 'consent_at' => now()])->save();
                if ($old) {
                    DB::afterCommit(fn () => Storage::disk($disk)->delete($old)); // CV lama baru dihapus bila lamaran tersimpan
                }

                return JobApplication::query()->create(['posting_id' => $posting->id, 'candidate_id' => $candidate->id]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }
    }
}
