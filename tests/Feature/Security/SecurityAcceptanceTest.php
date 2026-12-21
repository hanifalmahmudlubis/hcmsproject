<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\LeaveTypeSeeder;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Attendance/helpers.php';

/**
 * Tes T2 — kontrol docs/09 yang belum punya bukti di suite lain (matriks lengkap: docs/09 §9).
 * Sweep rute memakai daftar rute asli, jadi rute baru otomatis ikut diperiksa.
 */
const SEC_UUID0 = '00000000-0000-0000-0000-000000000000';

/** @return list<LaravelRoute> rute aplikasi (bukan vendor), tanpa HEAD/OPTIONS. */
function secRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->getActionName(), 'App\\') || $r->getActionName() === 'Closure' && ! str_starts_with($r->uri(), 'up'))
        ->reject(fn ($r) => str_starts_with($r->uri(), 'livewire') || str_starts_with($r->uri(), 'sanctum') || str_starts_with($r->uri(), 'storage/'))->values()->all();
}

function secFill(string $uri): string
{
    return '/'.preg_replace_callback('/\{[^}]+\}/', function ($m) {
        return $m[0] === '{type}' ? 'LEAVE' : (str_contains($m[0], 'kind') ? 'in' : (str_contains($m[0], 'category') ? 'TRANSPORT' : SEC_UUID0));
    }, $uri);
}

const SEC_PUBLIC_URIS = ['/', 'login', 'careers', 'careers/{jobPosting}', 'careers/{jobPosting}/apply', 'api/v1/auth/login', 'api/v1/public/jobs', 'api/v1/public/jobs/{jobPosting}', 'api/v1/public/jobs/{jobPosting}/apply'];

it('requires authentication on every route except the public allow-list (web redirects, API 401)', function () {
    $checked = 0;
    foreach (secRoutes() as $route) {
        if (in_array($route->uri(), SEC_PUBLIC_URIS, true) || str_starts_with($route->uri(), 'two-factor')) {
            continue;
        }
        foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
            $api = str_starts_with($route->uri(), 'api/');
            $res = $this->call($method, secFill($route->uri()), [], [], [], $api ? ['HTTP_ACCEPT' => 'application/json'] : []);
            if (str_starts_with($route->uri(), 'docs/api')) {
                expect($res->getStatusCode())->toBe(403, $route->uri()); // gate system.configure menolak tamu
            } elseif ($api) {
                expect($res->getStatusCode())->toBe(401, "$method {$route->uri()}");
            } else {
                expect([$res->getStatusCode(), $res->headers->get('Location')])->toBe([302, url('/login')], "$method {$route->uri()}");
            }
            $checked++;
        }
    }
    expect($checked)->toBeGreaterThan(300);
});

it('keeps the allow-listed public routes the only unauthenticated entry points', function () {
    $open = collect(secRoutes())->filter(fn ($r) => ! collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || str_starts_with($m, 'can:'))))
        ->map->uri()->unique()->sort()->values()->all();
    // docs/api* dilindungi gate system.configure (HardeningTest).
    $expected = collect([...SEC_PUBLIC_URIS, 'two-factor/challenge', 'logout', 'docs/api', 'docs/api.json'])->unique()->sort()->values()->all();
    // Rute yang melindungi diri lewat middleware grup (mis. `api.auth`) tidak muncul di sini; yang muncul harus subset allow-list.
    expect(array_diff($open, $expected))->toBe([]);
});

it('forbids a plain employee on every HR, payroll, settings and recruitment screen and endpoint', function () {
    $employee = userWithRole();
    $deny = ['employees', 'employees/create', 'employees/import', 'holidays', 'leave-types', 'org-units', 'positions', 'work-locations', 'work-schedules', 'payroll/', 'settings/',
        'performance/periods', 'job-postings', 'job-requisitions', 'applications', 'announcements/create', 'announcements/manage', 'attendance/summary', 'business-trips/report', 'team',
        'api/v1/employees', 'api/v1/org-units', 'api/v1/positions', 'api/v1/work-', 'api/v1/payroll/', 'api/v1/audit-logs', 'api/v1/integration-tokens', 'api/v1/performance/periods',
        'api/v1/job-', 'api/v1/applications', 'api/v1/attendance/summary'];
    $n = 0;
    foreach (secRoutes() as $route) {
        $uri = $route->uri();
        if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{') || ! collect($deny)->contains(fn ($d) => str_starts_with($uri, $d))) {
            continue;
        }
        $res = str_starts_with($uri, 'api/') ? $this->actingAs($employee, 'sanctum')->getJson("/$uri") : $this->actingAs($employee)->get("/$uri");
        expect($res->getStatusCode())->toBe(403, "employee GET /$uri");
        $n++;
    }
    expect($n)->toBeGreaterThan(25);
});

it('keeps super admin out of payroll and salary data (separation of duties)', function () {
    $admin = userWithRole('super_admin');
    foreach (['payroll/runs', 'payroll/settings', 'payroll/components', 'payroll/reports', 'payroll/loans'] as $uri) {
        $this->actingAs($admin)->get("/$uri")->assertForbidden();
    }
    foreach (['payroll/periods', 'payroll/settings', 'payroll/components', 'payroll/loans', 'payroll/adjustments'] as $uri) {
        $this->actingAs($admin, 'sanctum')->getJson("/api/v1/$uri")->assertForbidden();
    }
});

it('does not 500 on SQL injection strings in list filters', function () {
    $hr = userWithRole('hr_admin');
    $admin = userWithRole('super_admin');
    $payroll = userWithRole('payroll_officer');
    $payloads = ["' OR 1=1--", '1;SELECT pg_sleep(3)--', '"); DROP TABLE users;--', "%' UNION SELECT NULL--"];
    $n = 0;
    foreach (secRoutes() as $route) {
        $uri = $route->uri();
        if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{') || ! str_starts_with($uri, 'api/v1/')) {
            continue;
        }
        $user = str_starts_with($uri, 'api/v1/payroll') ? $payroll : (in_array($uri, ['api/v1/audit-logs', 'api/v1/integration-tokens'], true) ? $admin : $hr);
        foreach ($payloads as $p) {
            $qs = http_build_query(array_fill_keys(['search', 'q', 'sort', 'status', 'type', 'unit', 'org_unit', 'year', 'month', 'from', 'to', 'causer', 'event', 'subject_type', 'per_page', 'page'], $p));
            expect($this->actingAs($user, 'sanctum')->getJson("/$uri?$qs")->getStatusCode())->toBeLessThan(500, "GET /$uri $p");
            $n++;
        }
    }
    expect($n)->toBeGreaterThan(80);
    expect(DB::getSchemaBuilder()->hasTable('users'))->toBeTrue();
});

it('refuses form posts without a CSRF token (token mismatch) and exempts nothing', function () {
    $csrf = new class(app(), app(Encrypter::class)) extends ValidateCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false; // paksa middleware aktif; di test bawaannya dilewati
        }
    };
    $request = Request::create('/leave-requests', 'POST');
    $request->setLaravelSession(app('session.store'));
    expect(fn () => $csrf->handle($request, fn () => response('ok')))->toThrow(TokenMismatchException::class);

    $request = Request::create('/leave-requests', 'POST', ['_token' => 'salah']);
    $request->setLaravelSession(app('session.store'));
    expect(fn () => $csrf->handle($request, fn () => response('ok')))->toThrow(TokenMismatchException::class);

    // Tiap rute web yang mengubah data harus lewat grup `web` (yang memuat CSRF) dan tidak ada pengecualian.
    expect(app('router')->getMiddlewareGroups()['web'])->toContain(ValidateCsrfToken::class);
    foreach (secRoutes() as $route) {
        if (str_starts_with($route->uri(), 'api/') || ! array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS'])) {
            continue;
        }
        expect(in_array('web', $route->gatherMiddleware(), true))->toBeTrue($route->uri());
    }
    expect((fn () => $this->except)->call($csrf))->toBe([]);
});

it('uses safe session cookie settings (httponly, samesite lax) and no model is fully unguarded', function () {
    expect(config('session.http_only'))->toBeTrue()->and(config('session.same_site'))->toBe('lax');

    $models = collect(glob(app_path('Domain/*/Models/*.php')))->push(app_path('Models/User.php'))
        ->map(fn ($f) => 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($f, strlen(app_path()) + 1)))
        ->filter(fn ($c) => class_exists($c) && is_subclass_of($c, Model::class));
    expect($models->count())->toBeGreaterThan(40);
    foreach ($models as $class) {
        $m = new $class;
        expect($m->getGuarded())->not->toBe([], "$class memakai \$guarded = []")
            ->and($m->getFillable())->not->toContain('id', 'is_admin', 'role', 'roles', 'two_factor_secret')
            ->and(array_intersect($m->getFillable(), ['password', 'remember_token']) === [] || $class === User::class)->toBeTrue($class);
    }
});

it('ignores mass-assigned owner/status/days fields on self-service submissions', function () {
    $this->seed([ApprovalFlowSeeder::class, LeaveTypeSeeder::class]);
    CarbonImmutable::setTestNow('2026-11-30 05:00:00');
    $team = attendanceTeam();
    [$user, $employee] = $team['staf'];
    $employee->update(['join_date' => '2020-01-01']);
    $victim = Employee::factory()->create();
    $type = LeaveType::query()->where('code', 'ANNUAL')->sole();

    Sanctum::actingAs($user);
    $id = $this->postJson('/api/v1/leave-requests', ['leave_type_id' => $type->public_id, 'start_date' => '2026-12-22', 'end_date' => '2026-12-22', 'reason' => 'x',
        'employee_id' => $victim->public_id, 'status' => 'APPROVED', 'days' => 99, 'user_id' => 1, 'approved_at' => '2020-01-01'])->assertCreated()->json('data.id');
    $leave = LeaveRequest::query()->where('public_id', $id)->sole();
    expect($leave->employee_id)->toBe($employee->id)->and($leave->status->value)->toBe('PENDING')->and((float) $leave->days)->toBe(1.0);

    $ot = $this->postJson('/api/v1/overtime-requests', ['date' => '2026-12-22', 'start_time' => '17:00', 'end_time' => '18:00', 'reason' => 'x',
        'employee_id' => $victim->public_id, 'status' => 'APPROVED'])->assertCreated();
    expect($ot->json('data.status'))->toBe('PENDING')->and($ot->json('data.employee.id'))->toBe($employee->public_id);

    $this->patchJson("/api/v1/employees/{$employee->public_id}", ['status' => 'TERMINATED'])->assertForbidden();
    CarbonImmutable::setTestNow();
});

it('stores NIK, NPWP and bank account encrypted at rest and never in the audit log in plain text', function () {
    $hr = userWithRole('hr_admin');
    $e = Employee::factory()->create();
    $this->actingAs($hr, 'sanctum')->patchJson("/api/v1/employees/{$e->public_id}", ['nik_ktp' => '3201010101010009', 'npwp' => '12.345.678.9-012.345', 'bank_name' => 'BCA', 'bank_account' => '9876543210'])->assertOk();

    $raw = DB::table('employees')->where('id', $e->id)->first(['nik_ktp_enc', 'npwp_enc', 'bank_account_enc', 'nik_ktp_hash']);
    foreach ([$raw->nik_ktp_enc => '3201010101010009', $raw->npwp_enc => '12.345.678.9-012.345', $raw->bank_account_enc => '9876543210'] as $stored => $plain) {
        expect($stored)->not->toContain($plain)->and(strlen($stored))->toBeGreaterThan(60);
    }
    expect($raw->nik_ktp_hash)->not->toContain('3201010101010009');
    $logged = Activity::query()->where('subject_type', $e->getMorphClass())->get()->map(fn ($a) => json_encode($a->properties))->implode('|');
    expect($logged)->not->toContain('3201010101010009')->not->toContain('9876543210')->not->toContain('12.345.678.9');
});

it('never writes passwords or tokens to the audit log on failed login and keeps responses non-enumerating', function () {
    User::factory()->create(['email' => 'ada@demo.test', 'password' => 'rahasia-123']);
    $this->post('/login', ['email' => 'ada@demo.test', 'password' => 'salah-banget-1'])->assertSessionHasErrors('email');
    $existing = session('errors')->first('email');
    $this->post('/login', ['email' => 'tidak.ada@demo.test', 'password' => 'salah-banget-2'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe($existing);

    $known = $this->postJson('/api/v1/auth/login', ['email' => 'ada@demo.test', 'password' => 'salah-banget-3'])->assertStatus(422)->json();
    $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'tidak.ada@demo.test', 'password' => 'salah-banget-4'])->assertStatus(422)->json();
    expect($unknown)->toBe($known);

    $logged = Activity::query()->where('log_name', 'auth')->get()->map(fn ($x) => json_encode($x->properties))->implode('|');
    expect($logged)->toContain('ada@demo.test')->not->toContain('salah-banget')->not->toContain('rahasia-123');
});

it('does not follow redirect parameters on login (no open redirect)', function () {
    User::factory()->create(['email' => 'ada@demo.test', 'password' => 'rahasia-123']);
    $this->post('/login?next=http://evil.test&redirect=//evil.test', ['email' => 'ada@demo.test', 'password' => 'rahasia-123', 'redirect' => 'http://evil.test', 'next' => '//evil.test', 'intended' => 'http://evil.test'])
        ->assertRedirect('/dashboard');
});

it('sends the full set of security headers, with HSTS only over HTTPS', function () {
    $plain = $this->get('/login')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($plain->headers->has('Strict-Transport-Security'))->toBeFalse();
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    $this->getJson('/api/v1/me')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('requires 2FA for exactly the roles documented in docs/09 §4', function () {
    expect(config('hcms.security.two_factor_roles'))->toEqualCanonicalizing(['super_admin', 'hr_admin', 'payroll_officer', 'payroll_approver']);
    expect(config('hcms.security.enforce_two_factor'))->toBeFalse(); // phpunit.xml mematikannya; produksi default true (config/hcms.php)
    expect(file_get_contents(config_path('hcms.php')))->toContain("env('HCMS_ENFORCE_TWO_FACTOR', true)");
});

it('enforces the password policy: min 10 chars with letters and numbers', function () {
    $rule = fn (string $p) => validator(['password' => $p], ['password' => Password::default()])->passes();
    expect($rule('pendek1'))->toBeFalse()->and($rule('hanyahurufpanjang'))->toBeFalse()->and($rule('1234567890123'))->toBeFalse()->and($rule('kombinasi-aman-12'))->toBeTrue();
});

it('rejects path traversal and unknown kinds on file download routes', function () {
    $u = userWithRole('hr_admin');
    foreach (['/documents/..%2f..%2f.env/download', '/attendance/'.SEC_UUID0.'/photo/..%2f..%2f.env', '/attendance/'.SEC_UUID0.'/photo/etc', '/careers/..%2f..%2f.env', '/payslips/..%2f.env/download', '/leave-requests/..%2f.env/attachment'] as $path) {
        expect($this->actingAs($u)->get($path)->getStatusCode())->toBeIn([403, 404], $path);
    }
});

it('lists payroll periods that already have runs (regression: PayrollRunResource ctor received the collection key)', function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $officer = userWithRole('payroll_officer');
    $svc = app(PayrollRunService::class);
    $period = $svc->createPeriod(2026, 1);
    $run = $svc->createRun($period, PayrollRunType::REGULAR, $officer);

    $this->actingAs($officer, 'sanctum')->getJson('/api/v1/payroll/periods')->assertOk()
        ->assertJsonPath('data.0.runs.0.id', $run->public_id)->assertJsonPath('data.0.runs.0.status', 'DRAFT');
});
