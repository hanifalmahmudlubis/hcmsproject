<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Laravel\Sanctum\Http\Middleware\CheckAbilities;

/** Sanctum CheckAbilities, tetapi hanya memaksa untuk token terbatas (integrasi); token user ['*'] & sesi SPA lolos. */
class CheckTokenAbilities extends CheckAbilities
{
    public function handle($request, $next, ...$abilities)
    {
        return RequireTokenAbility::isLimited($request) ? parent::handle($request, $next, ...$abilities) : $next($request);
    }
}
