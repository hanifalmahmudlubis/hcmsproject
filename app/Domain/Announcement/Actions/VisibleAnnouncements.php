<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Actions;

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Support\AnnouncementAudience;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Pengumuman tayang yang menargetkan user (pin dulu), dengan flag is_read. Disaring di PHP: jumlah pengumuman aktif kecil. */
class VisibleAnnouncements
{
    public function __construct(private readonly SupervisorResolver $resolver) {}

    /** @return Collection<int, Announcement> */
    public function handle(User $user): Collection
    {
        $audience = new AnnouncementAudience($user->employee, $this->resolver);
        $read = DB::table('announcement_reads')->where('user_id', $user->id)->pluck('announcement_id')->all();

        return Announcement::query()->active()->get()->filter($audience->matches(...))->values()
            ->each(fn (Announcement $a) => $a->setAttribute('is_read', in_array($a->id, $read, true)));
    }

    public function find(User $user, string $publicId): Announcement
    {
        return $this->handle($user)->firstWhere('public_id', $publicId)
            ?? throw (new ModelNotFoundException)->setModel(Announcement::class);
    }

    /** Idempotent: unique(announcement_id, user_id) + insertOrIgnore. */
    public function markRead(User $user, Announcement $announcement): void
    {
        DB::table('announcement_reads')->insertOrIgnore(['announcement_id' => $announcement->id, 'user_id' => $user->id, 'read_at' => now()]);
    }
}
