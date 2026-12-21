<?php

declare(strict_types=1);

namespace App\Domain\Approval\Notifications;

use App\Domain\Approval\Models\ApprovalRequest;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (channel database). kind: 'pending' | 'reminder' | 'escalated' (ke approver) | 'status' (ke pemohon).
 * shortcut: hanya in-app; email/push menyusul bila dibutuhkan (docs/17 Tahap 3 hanya minta in-app).
 */
class ApprovalNotification extends Notification
{
    public function __construct(private readonly ApprovalRequest $request, private readonly string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $type = $this->request->flow()->value('request_type');

        return [
            'kind' => $this->kind,
            'approval_request_id' => $this->request->public_id,
            'request_type' => $type,
            'status' => $this->request->status->value,
            'step' => $this->request->current_step_sequence,
            'message' => match ($this->kind) {
                'pending' => __('Pengajuan :type menunggu persetujuan Anda.', ['type' => $type]),
                'reminder' => __('Pengingat: pengajuan :type sudah melewati batas waktu SLA dan menunggu persetujuan Anda.', ['type' => $type]),
                'escalated' => __('Pengajuan :type dieskalasi kepada Anda karena approver sebelumnya tidak merespons.', ['type' => $type]),
                default => __('Pengajuan :type Anda berstatus :status.', ['type' => $type, 'status' => $this->request->status->value]),
            },
        ];
    }
}
