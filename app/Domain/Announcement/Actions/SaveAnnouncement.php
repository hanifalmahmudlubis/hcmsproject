<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Actions;

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Support\HtmlSanitizer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Buat/ubah pengumuman; body_html SELALU disanitasi sebelum disimpan (docs/07 §3). */
class SaveAnnouncement
{
    /** @param array<string, mixed> $data */
    public function handle(?Announcement $announcement, User $by, array $data): Announcement
    {
        if (array_key_exists('body_html', $data)) {
            $data['body_html'] = HtmlSanitizer::clean((string) $data['body_html']);
            if (trim(strip_tags($data['body_html'])) === '') {
                throw ValidationException::withMessages(['body_html' => __('Isi pengumuman tidak boleh kosong.')]);
            }
        }
        if (array_key_exists('audience', $data)) {
            $units = array_values(array_unique($data['audience']['units'] ?? []));
            $levels = array_values(array_unique(array_map('intval', $data['audience']['bod_levels'] ?? [])));
            $data['audience'] = $units || $levels ? ['units' => $units, 'bod_levels' => $levels] : null;
        }

        $announcement ??= new Announcement(['created_by' => $by->id, 'publish_at' => now()]);
        $announcement->fill($data)->save();
        activity()->performedOn($announcement)->causedBy($by)->event($announcement->wasRecentlyCreated ? 'announcement.created' : 'announcement.updated')
            ->log('Pengumuman disimpan');

        return $announcement;
    }
}
