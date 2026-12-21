<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\NewAccessToken;

/**
 * Token integrasi = satu user layanan (role `integration`, tanpa permission, tidak bisa login web/API
 * dengan password) per token. Alasan: token tidak mewarisi hak admin pembuatnya, causer audit jelas,
 * dan revoke cukup menghapus token + menonaktifkan user layanan. docs/08 §2, docs/09 §4.
 */
class IntegrationTokens
{
    /** @return LengthAwarePaginator<int, User> */
    public function list(int $perPage = 20): LengthAwarePaginator
    {
        return User::role('integration')->where('is_active', true)->with('tokens')->latest('id')->paginate($perPage)->withQueryString();
    }

    /** @param  list<string>  $abilities */
    public function issue(string $name, array $abilities, int $days, User $actor): NewAccessToken
    {
        return DB::transaction(function () use ($name, $abilities, $days, $actor) {
            $service = User::query()->create([
                'name' => 'Integrasi: '.$name,
                'email' => 'integration-'.Str::uuid().'@integration.invalid',
                'password' => Str::random(64), // tidak pernah dipakai; AttemptLogin juga menolak karena tidak diketahui siapa pun
                'is_active' => true,
            ])->assignRole('integration');

            $token = $service->createToken($name, array_values(array_unique($abilities)), now()->addDays($days));

            // Plaintext token TIDAK dicatat (docs/09 §8).
            activity('system')->performedOn($service)->causedBy($actor)->event('integration_token.created')
                ->withProperties(['name' => $name, 'abilities' => $token->accessToken->abilities, 'expires_at' => $token->accessToken->expires_at?->toIso8601String()])
                ->log('integration_token.created');

            return $token;
        });
    }

    public function find(string $publicId): User
    {
        return User::role('integration')->where('is_active', true)->where('public_id', $publicId)->firstOrFail();
    }

    public function revoke(User $service, User $actor): void
    {
        DB::transaction(function () use ($service, $actor) {
            $names = $service->tokens()->pluck('name')->all();
            $service->tokens()->delete();
            $service->forceFill(['is_active' => false])->save();

            activity('system')->performedOn($service)->causedBy($actor)->event('integration_token.revoked')
                ->withProperties(['names' => $names])->log('integration_token.revoked');
        });
    }
}
