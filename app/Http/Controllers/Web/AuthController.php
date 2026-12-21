<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Auth\Actions\AttemptLogin;
use App\Domain\System\Actions\TwoFactorAuth;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AttemptLogin $attempt, TwoFactorAuth $twoFactor): RedirectResponse
    {
        $user = $attempt->handle($request->string('email')->toString(), $request->string('password')->toString());

        if ($twoFactor->enabled($user)) {
            // Belum login penuh: hanya id pending di sesi sampai challenge lolos.
            $request->session()->regenerate();
            $request->session()->put('two_factor.login', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp]);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Wajib 2FA & belum enrol: middleware EnsureTwoFactorEnrolled mengarahkan ke setup.
        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        activity('auth')->causedBy($request->user())->log('logout');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
