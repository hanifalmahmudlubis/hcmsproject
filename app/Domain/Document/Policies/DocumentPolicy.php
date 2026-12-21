<?php

declare(strict_types=1);

namespace App\Domain\Document\Policies;

use App\Domain\Document\Models\Document;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('document.manage') || $user->can('document.view');
    }

    public function view(User $user, Document $document): bool
    {
        // shortcut: document.view (atasan) belum diberi akses; scope tim menyusul di Tahap 11.
        return $user->can('document.manage')
            || $document->employee_id === $user->employee?->id;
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
