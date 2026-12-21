<?php

declare(strict_types=1);

namespace App\Domain\Document\Policies;

use App\Domain\Document\Models\Document;
use App\Models\User;

/** Aturan baca lintas-karyawan ada di Document::scopeReadableBy; Policy ini untuk aksi tulis. */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('document.manage') || $user->can('document.view');
    }

    public function view(User $user, Document $document): bool
    {
        return Document::query()->readableBy($user)->whereKey($document->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('document.manage');
    }

    public function update(User $user, Document $document): bool
    {
        return $user->can('document.manage');
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('document.manage');
    }
}
