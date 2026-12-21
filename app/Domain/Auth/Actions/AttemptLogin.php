<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi kredensial — dipakai login web & API. Pesan error sama untuk email salah,
 * password salah, dan user nonaktif agar tidak bisa dipakai enumerasi akun.
 */
class AttemptLogin
{
    public function handle(string $email, string $password): User
    {
        $user = User::query()->where('email', mb_strtolower($email))->first();

        if (! $user || ! $user->is_active || ! Hash::check($password, $user->password)) {
            activity('auth')->withProperties(['email' => mb_strtolower($email)])->log('login_failed');

            throw ValidationException::withMessages([
                'email' => __('Email atau password salah.'),
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        activity('auth')->causedBy($user)->log('login');

        return $user;
    }
}
