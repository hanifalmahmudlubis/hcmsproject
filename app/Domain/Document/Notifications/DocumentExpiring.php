<?php

declare(strict_types=1);

namespace App\Domain\Document\Notifications;

use App\Domain\Document\Models\Document;
use Illuminate\Notifications\Notification;

/** In-app (database): dokumen karyawan segera kedaluwarsa (FR-DOC-04). */
class DocumentExpiring extends Notification
{
    public function __construct(private readonly Document $document, private readonly int $days) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'document_expiring',
            'document_id' => $this->document->public_id,
            'days' => $this->days,
            'message' => __('Dokumen ":t" milik :n berakhir dalam :d hari.', ['t' => $this->document->title, 'n' => $this->document->employee->full_name, 'd' => $this->days]),
        ];
    }
}
