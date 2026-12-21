<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\System\Actions\TwoFactorAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** User wajib 2FA yang belum enrol (mis. sesi lama) hanya boleh ke halaman setup & logout. */
class EnsureTwoFactorEnrolled
{
    public function __construct(private readonly TwoFactorAuth $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $this->twoFactor->mustEnrol($user) && ! $request->routeIs('two-factor.*', 'logout')) {
            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
