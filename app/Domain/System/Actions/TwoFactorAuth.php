<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Domain\System\Support\Totp;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Str;

/** 2FA TOTP (docs/09 §4): enrol, verifikasi challenge, recovery code sekali pakai, nonaktifkan/reset. */
class TwoFactorAuth
{
    public function required(User $user): bool
    {
        return $user->hasAnyRole((array) config('hcms.security.two_factor_roles'));
    }

    /** Wajib tapi belum enrol, dan penegakan aktif. */
    public function mustEnrol(User $user): bool
    {
        return config('hcms.security.enforce_two_factor') && $this->required($user) && ! $this->enabled($user);
    }

    public function enabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null;
    }

    /** Secret belum terkonfirmasi dipakai ulang agar refresh halaman tidak mengganti QR/secret. */
    public function beginSetup(User $user): string
    {
        if ($this->enabled($user)) {
            throw new DomainError('TWO_FACTOR_ALREADY_ENABLED', __('2FA sudah aktif.'), 422);
        }
        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_last_step' => null])->save();
        }

        return $user->two_factor_secret;
    }

    public function uri(User $user): string
    {
        return Totp::uri((string) $user->two_factor_secret, $user->email, (string) config('app.name'));
    }

    /** @return list<string> recovery code mentah (ditampilkan sekali) */
    public function confirm(User $user, string $code): array
    {
        $step = $user->two_factor_secret && ! $this->enabled($user) ? Totp::verify($user->two_factor_secret, $code) : null;
        if ($step === null) {
            throw new DomainError('TWO_FACTOR_INVALID', __('Kode verifikasi salah.'), 422);
        }
        $plain = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $plain),
        ])->save();
        activity('auth')->causedBy($user)->event('two_factor.enabled')->log('two_factor.enabled');

        return $plain;
    }

    /** Verifikasi kode TOTP atau recovery code; true bila lolos (kode dikonsumsi). */
    public function verify(User $user, ?string $code, ?string $recoveryCode = null): bool
    {
        if (! $this->enabled($user)) {
            return false;
        }
        if ($code !== null && $code !== '') {
            $step = Totp::verify((string) $user->two_factor_secret, preg_replace('/\s+/', '', $code), $user->two_factor_last_step);
            if ($step === null) {
                return false;
            }
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }
        if ($recoveryCode !== null && $recoveryCode !== '') {
            $hash = hash('sha256', Str::lower(trim($recoveryCode)));
            $codes = (array) $user->two_factor_recovery_codes;
            foreach ($codes as $i => $stored) {
                if (hash_equals($stored, $hash)) {
                    unset($codes[$i]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    activity('auth')->causedBy($user)->event('two_factor.recovery_used')->log('two_factor.recovery_used');

                    return true;
                }
            }
        }

        return false;
    }

    public function disable(User $user, ?User $actor = null): void
    {
        $user->forceFill([
            'two_factor_secret' => null, 'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null, 'two_factor_last_step' => null,
        ])->save();
        $event = $actor ? 'two_factor.reset' : 'two_factor.disabled';
        activity('auth')->performedOn($user)->causedBy($actor ?? $user)->event($event)->log($event);
    }

    public function reset(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new DomainError('TWO_FACTOR_SELF_RESET', __('Anda tidak dapat mereset 2FA akun sendiri.'), 422);
        }
        $this->disable($user, $actor);
        $user->tokens()->delete();
    }
}
