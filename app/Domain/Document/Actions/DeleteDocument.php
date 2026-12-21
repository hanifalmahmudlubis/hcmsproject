<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Models\Document;
use App\Models\User;

/** Soft delete; file fisik sengaja dipertahankan (dokumen kepegawaian bisa perlu dipulihkan/diaudit). */
class DeleteDocument
{
    public function handle(Document $document, User $by): void
    {
        $document->delete();
        activity()->performedOn($document)->causedBy($by)->event('document.deleted')->log('Dokumen dihapus');
    }
}
