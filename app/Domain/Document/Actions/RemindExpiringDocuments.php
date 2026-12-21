<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Models\Document;
use App\Domain\Document\Notifications\DocumentExpiring;
use App\Models\User;
use Illuminate\Support\Collection;

/** FR-DOC-04: H-30 & H-7 ke pemilik + HR. Idempotent: pasangan (dokumen, H-n) hanya dikirim sekali per penerima. */
class RemindExpiringDocuments
{
    /** @return int jumlah notifikasi terkirim */
    public function handle(): int
    {
        $today = now(config('hcms.display_timezone'))->startOfDay()->toImmutable();
        $hr = User::permission('document.manage')->get();
        $sent = 0;

        foreach (config('hcms.documents.remind_days') as $days) {
            $documents = Document::query()->with('employee.user')->whereDate('expires_at', $today->addDays($days)->toDateString())->get();
            foreach ($documents as $document) {
                $recipients = new Collection([$document->employee->user, ...$hr]);
                foreach ($recipients->filter()->unique('id') as $user) {
                    $already = $user->notifications()->where('type', DocumentExpiring::class)->get()
                        ->contains(fn ($n) => ($n->data['document_id'] ?? null) === $document->public_id && ($n->data['days'] ?? null) === $days);
                    if (! $already) {
                        $user->notify(new DocumentExpiring($document, $days));
                        $sent++;
                    }
                }
            }
        }

        return $sent;
    }
}
