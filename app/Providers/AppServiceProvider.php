<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\CompanySettings;
use App\Support\Database\EnableRowLevelSecurity;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CompanySettings::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Event::listen(MigrationsEnded::class, EnableRowLevelSecurity::class);

        // User nonaktif tidak bisa memakai token lama (selain token juga dihapus saat dinonaktifkan).
        Sanctum::authenticateAccessTokensUsing(fn (PersonalAccessToken $token, bool $isValid) => $isValid && $token->tokenable?->is_active);

        // FR-AUD-01: audit log mencatat IP pemicu (kosong untuk job/command tanpa request).
        Activity::creating(function (Activity $activity): void {
            if (! $activity->properties->has('ip') && ($ip = request()->ip())) {
                $activity->properties = $activity->properties->put('ip', $ip);
            }
        });

        // Scramble /docs/api: env local terbuka (default paket); selain itu hanya system.configure.
        Gate::define('viewApiDocs', fn (?User $user = null) => (bool) $user?->can('system.configure'));

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());

        // docs/08 §4
        // docs/09 §4: 5/menit per email+IP, plus 20/jam per email saja (serangan terdistribusi).
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(20)->by('email:'.Str::lower((string) $request->input('email'))),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by(($request->session()->get('two_factor.login.id') ?? '').'|'.$request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('public-apply', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
    }
}
