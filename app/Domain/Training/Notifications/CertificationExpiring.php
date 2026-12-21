<?php

declare(strict_types=1);

namespace App\Domain\Training\Notifications;

use App\Domain\Training\Models\Certification;
use Illuminate\Notifications\Notification;

/** Pengingat sertifikasi akan kedaluwarsa (FR-TRN-04), in-app. shortcut: email/push menyusul. */
class CertificationExpiring extends Notification
{
    public function __construct(private readonly Certification $certification, private readonly int $days) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'certification_expiring',
            'certification_id' => $this->certification->public_id,
            'days' => $this->days,
            'message' => __('Sertifikasi :name milik :who kedaluwarsa dalam :days hari (:date).', [
                'name' => $this->certification->name, 'who' => $this->certification->employee->full_name,
                'days' => $this->days, 'date' => $this->certification->expires_at->toDateString(),
            ]),
        ];
    }
}
