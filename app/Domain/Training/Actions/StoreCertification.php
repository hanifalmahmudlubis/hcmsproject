<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Document\Enums\DocumentCategory;
use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Models\Certification;
use App\Domain\Training\Models\TrainingParticipant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Simpan sertifikat (file privat nama acak → documents CERTIFICATE → certifications), opsional terkait peserta pelatihan. */
class StoreCertification
{
    /** @param array{name: string, issuer?: string|null, number?: string|null, issued_at?: string|null, expires_at?: string|null} $data */
    public function handle(Employee $employee, User $actor, array $data, UploadedFile $file, ?TrainingParticipant $participant = null): Certification
    {
        $disk = config('hcms.attendance.photo_disk');
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$file->getMimeType()] ?? 'bin';
        $path = $file->storeAs('certificates', Str::random(40).'.'.$ext, $disk);

        try {
            return DB::transaction(function () use ($employee, $actor, $data, $file, $participant, $path) {
                $document = Document::query()->create([
                    'employee_id' => $employee->id, 'category' => DocumentCategory::CERTIFICATE, 'title' => $data['name'], 'number' => $data['number'] ?? null,
                    'issued_at' => $data['issued_at'] ?? null, 'expires_at' => $data['expires_at'] ?? null,
                    'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'uploaded_by' => $actor->id,
                ]);
                $participant?->update(['certificate_document_id' => $document->id]);

                return Certification::query()->create([...$data, 'employee_id' => $employee->id, 'document_id' => $document->id]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }
    }
}
