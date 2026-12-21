<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Exceptions\DomainError;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Default-deny untuk token ber-ability terbatas (token integrasi): route harus menyatakan `abilities:`/`ability:`
 * secara eksplisit. Token user biasa (['*']) tidak terpengaruh. docs/09 §4.
 */
class RequireTokenAbility
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (self::isLimited($request)) {
            $declared = collect($request->route()?->gatherMiddleware() ?? [])
                ->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'abilities:') || str_starts_with($m, 'ability:')));
            if (! $declared) {
                throw new DomainError('TOKEN_ABILITY_DENIED', __('Token ini tidak memiliki akses ke endpoint ini.'), 403);
            }
        }

        return $next($request);
    }

    /** Hanya PersonalAccessToken nyata ber-abilities array tanpa '*'; sesi SPA (TransientToken) & mock actingAs tidak terbatas. */
    public static function isLimited(Request $request): bool
    {
        $token = $request->user()?->currentAccessToken();

        return $token instanceof PersonalAccessToken && is_array($token->abilities) && ! in_array('*', $token->abilities, true);
    }
}
