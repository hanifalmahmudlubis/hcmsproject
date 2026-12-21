<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** FR-DOC-01/05: file disimpan di disk privat dengan nama acak; MIME dari isi file (bukan nama klien). */
class UploadDocument
{
    private const EXT = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** @param array<string, mixed> $data category,title,number,issued_at,expires_at */
    public function handle(Employee $employee, User $by, UploadedFile $file, array $data): Document
    {
        $disk = Storage::disk(config('hcms.documents.disk'));
        $mime = (string) $file->getMimeType();
        $path = 'documents/'.Str::uuid().'.'.self::EXT[$mime];
        $disk->put($path, $file->getContent());

        try {
            return DB::transaction(function () use ($employee, $by, $data, $path, $mime, $file) {
                $document = Document::create([...$data, 'employee_id' => $employee->id, 'path' => $path, 'mime' => $mime,
                    'size' => $file->getSize(), 'uploaded_by' => $by->id]);
                activity()->performedOn($document)->causedBy($by)->event('document.uploaded')
                    ->withProperties(['employee' => $employee->public_id, 'category' => $document->category->value])->log('Dokumen diunggah');

                return $document;
            });
        } catch (Throwable $e) {
            $disk->delete($path); // jangan tinggalkan file yatim
            throw $e;
        }
    }
}
