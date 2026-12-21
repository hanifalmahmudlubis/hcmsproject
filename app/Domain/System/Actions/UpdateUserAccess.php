<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ubah role & status aktif user (Pengaturan > User & Role). Menjaga minimal satu super_admin aktif.
 */
class UpdateUserAccess
{
    /** @param  list<string>  $roles */
    public function syncRoles(User $user, array $roles, User $actor): User
    {
        if ($user->is($actor)) {
            throw new DomainError('USER_SELF_ROLE_CHANGE', __('Anda tidak dapat mengubah role akun sendiri.'), 422);
        }
        if (in_array('payroll_officer', $roles, true) && in_array('payroll_approver', $roles, true)) {
            throw new DomainError('USER_ROLE_CONFLICT', __('Petugas payroll dan approver payroll harus orang berbeda.'), 422);
        }

        return DB::transaction(function () use ($user, $roles, $actor) {
            $before = $user->getRoleNames()->sort()->values()->all();
            $user->syncRoles(array_values(array_unique(['employee', ...$roles])));
            $this->ensureAdminLeft();

            $after = $user->getRoleNames()->sort()->values()->all();
            if ($before !== $after) {
                activity('system')->performedOn($user)->causedBy($actor)->event('user.roles_changed')
                    ->withProperties(['before' => $before, 'after' => $after])->log('user.roles_changed');
            }

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): User
    {
        if (! $active && $user->is($actor)) {
            throw new DomainError('USER_SELF_DEACTIVATE', __('Anda tidak dapat menonaktifkan akun sendiri.'), 422);
        }

        return DB::transaction(function () use ($user, $active, $actor) {
            // remember_token diganti agar cookie "ingat saya" lama tidak bisa memulihkan sesi.
            $user->forceFill(['is_active' => $active] + ($active ? [] : ['remember_token' => Str::random(60)]))->save();
            $this->ensureAdminLeft();

            if (! $active) {
                // Putus akses yang sedang berjalan: token API & sesi web.
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }
            }

            $event = $active ? 'user.activated' : 'user.deactivated';
            activity('system')->performedOn($user)->causedBy($actor)->event($event)->log($event);

            return $user;
        });
    }

    /** Dipanggil di dalam transaksi: rollback bila tidak tersisa super_admin aktif. */
    private function ensureAdminLeft(): void
    {
        if (User::role('super_admin')->where('is_active', true)->doesntExist()) {
            throw new DomainError('LAST_SYSTEM_ADMIN', __('Minimal harus ada satu super admin aktif.'), 422);
        }
    }
}
