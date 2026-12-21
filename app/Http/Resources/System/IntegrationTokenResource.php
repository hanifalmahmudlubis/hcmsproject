<?php

declare(strict_types=1);

namespace App\Http\Resources\System;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Token integrasi tanpa nilai token. `id` = public_id user layanan (dipakai untuk revoke).
 *
 * @mixin User
 */
class IntegrationTokenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $token = $this->tokens->first();

        return [
            'id' => $this->public_id,
            'name' => $token?->name,
            'abilities' => $token?->abilities ?? [],
            'expires_at' => $token?->expires_at?->toIso8601String(),
            'last_used_at' => $token?->last_used_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
