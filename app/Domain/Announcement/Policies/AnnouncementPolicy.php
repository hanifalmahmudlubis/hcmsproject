<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Policies;

use App\Domain\Announcement\Models\Announcement;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('announcement.manage');
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->can('announcement.manage');
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->can('announcement.manage');
    }
}
