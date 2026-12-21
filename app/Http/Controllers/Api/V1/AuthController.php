<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\Actions\AttemptLogin;
use App\Domain\System\Actions\TwoFactorAuth;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AttemptLogin $attempt, TwoFactorAuth $twoFactor): JsonResponse
    {
        $user = $attempt->handle($request->string('email')->toString(), $request->string('password')->toString());

        if ($twoFactor->enabled($user)) {
            $code = $request->input('code');
            $recovery = $request->input('recovery_code');
            if (blank($code) && blank($recovery)) {
                throw new DomainError('TWO_FACTOR_REQUIRED', __('Kode 2FA wajib diisi.'), 422);
            }
            if (! $twoFactor->verify($user, is_string($code) ? $code : null, is_string($recovery) ? $recovery : null)) {
                throw new DomainError('TWO_FACTOR_INVALID', __('Kode verifikasi salah.'), 422);
            }
        } elseif ($twoFactor->mustEnrol($user)) {
            throw new DomainError('TWO_FACTOR_SETUP_REQUIRED', __('Akun Anda wajib 2FA. Aktifkan lewat aplikasi web terlebih dahulu.'), 403);
        }

        $token = $user->createToken(
            $request->string('device_name', 'api')->toString(),
            ['*'],
            now()->addDays(30), // docs/09 §4 — token user 30 hari
        );

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user->load('roles')),
        ]]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roles'));
    }
}
