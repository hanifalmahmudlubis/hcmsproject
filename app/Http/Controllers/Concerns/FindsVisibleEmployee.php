<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Karyawan di luar scope user → 404, bukan 403, agar keberadaan data tidak bocor (docs/09 §3).
 */
trait FindsVisibleEmployee
{
    protected function findVisibleEmployee(User $user, string $publicId): Employee
    {
        if (! Str::isUuid($publicId)) {
            throw (new ModelNotFoundException)->setModel(Employee::class);
        }

        return Employee::query()->visibleTo($user)->where('public_id', $publicId)->firstOrFail();
    }
}
