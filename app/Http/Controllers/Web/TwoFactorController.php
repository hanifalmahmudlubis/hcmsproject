<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\System\Actions\TwoFactorAuth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorAuth $twoFactor) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request) ? view('auth.two-factor-challenge') : redirect()->route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:20']]);
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $this->twoFactor->verify($user, $data['code'] ?? null, $data['recovery_code'] ?? null)) {
            activity('auth')->causedBy($user)->log('two_factor_failed');

            return back()->withErrors(['code' => __('Kode verifikasi salah.')]);
        }

        $remember = (bool) $request->session()->pull('two_factor.login.remember');
        $request->session()->forget('two_factor.login');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function setup(Request $request): View|RedirectResponse
    {
        try {
            $secret = $this->twoFactor->beginSetup($request->user());
        } catch (DomainError) {
            return redirect()->route('profile.show');
        }

        return view('auth.two-factor-setup', ['secret' => $secret, 'uri' => $this->twoFactor->uri($request->user())]);
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        try {
            $codes = $this->twoFactor->confirm($request->user(), preg_replace('/\s+/', '', $data['code']));
        } catch (DomainError $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return view('auth.two-factor-recovery', ['codes' => $codes]);
    }

    /** Nonaktifkan 2FA sendiri — hanya untuk user yang tidak wajib 2FA; butuh password. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        abort_if($this->twoFactor->required($request->user()), 403);
        $this->twoFactor->disable($request->user());

        return to_route('profile.show')->with('status', __('2FA dinonaktifkan.'));
    }

    /** Super admin mereset 2FA user lain (kehilangan perangkat). Route di grup can:system.configure. */
    public function reset(Request $request, string $user): RedirectResponse
    {
        $target = User::query()->where('public_id', $user)->firstOrFail();
        try {
            $this->twoFactor->reset($target, $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['two_factor' => $e->getMessage()]);
        }

        return to_route('settings.users.edit', $target)->with('status', __('2FA :name direset.', ['name' => $target->name]));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor.login');
        if (! $pending || now()->timestamp - $pending['at'] > 300) {
            return null;
        }

        return User::query()->where('is_active', true)->find($pending['id']);
    }
}
