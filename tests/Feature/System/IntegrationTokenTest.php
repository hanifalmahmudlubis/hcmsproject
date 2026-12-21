<?php

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

it('creates an integration token once (201) for a dedicated service account', function () {
    $admin = userWithRole('super_admin');
    Sanctum::actingAs($admin);

    $res = $this->postJson('/api/v1/integration-tokens', ['name' => 'ERP', 'abilities' => ['employees.read', 'leave.read'], 'expires_in_days' => 30])
        ->assertCreated()
        ->assertJsonPath('data.name', 'ERP')
        ->assertJsonPath('data.abilities', ['employees.read', 'leave.read'])
        ->assertJsonPath('meta.token_type', 'Bearer');

    $plain = $res->json('meta.token');
    $token = PersonalAccessToken::findToken($plain);
    expect($token)->not->toBeNull()
        ->and($token->tokenable->is($admin))->toBeFalse()
        ->and($token->tokenable->hasRole('integration'))->toBeTrue()
        ->and($token->tokenable->getAllPermissions()->pluck('name')->sort()->values()->all())->toBe(['attendance.view', 'employee.view', 'payroll.view'])
        ->and($token->expires_at->isSameDay(now()->addDays(30)))->toBeTrue()
        ->and($res->json('data.id'))->toBe($token->tokenable->public_id);

    $log = Activity::query()->where('event', 'integration_token.created')->sole();
    expect($log->causer->is($admin))->toBeTrue()
        ->and(json_encode($log->properties))->not->toContain(explode('|', $plain)[1]);

    // Daftar tidak pernah memuat nilai token.
    $list = $this->getJson('/api/v1/integration-tokens')->assertOk()->assertJsonCount(1, 'data');
    expect($list->getContent())->not->toContain(explode('|', $plain)[1]);
});

it('uses the configured default expiry', function () {
    config(['hcms.system.integration_token_days' => 7]);
    Sanctum::actingAs(userWithRole('super_admin'));

    $res = $this->postJson('/api/v1/integration-tokens', ['name' => 'BI', 'abilities' => ['attendance.read']])->assertCreated();

    expect(PersonalAccessToken::findToken($res->json('meta.token'))->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();
});

it('validates integration token input (422)', function (array $body, string $field) {
    Sanctum::actingAs(userWithRole('super_admin'));

    $this->postJson('/api/v1/integration-tokens', $body)->assertStatus(422)->assertJsonValidationErrors([$field], 'error.details');
})->with([
    'no name' => [['abilities' => ['leave.read']], 'name'],
    'no abilities' => [['name' => 'X', 'abilities' => []], 'abilities'],
    'unknown ability' => [['name' => 'X', 'abilities' => ['*']], 'abilities.0'],
    'expiry too long' => [['name' => 'X', 'abilities' => ['leave.read'], 'expires_in_days' => 366], 'expires_in_days'],
    'expiry zero' => [['name' => 'X', 'abilities' => ['leave.read'], 'expires_in_days' => 0], 'expires_in_days'],
]);

it('revokes a token: it stops authenticating and the revoke is audited', function () {
    $admin = userWithRole('super_admin');
    Sanctum::actingAs($admin);
    $res = $this->postJson('/api/v1/integration-tokens', ['name' => 'ERP', 'abilities' => ['payroll.read']])->assertCreated();
    $plain = $res->json('meta.token');

    $this->deleteJson('/api/v1/integration-tokens/'.$res->json('data.id'))->assertNoContent();

    expect(PersonalAccessToken::findToken($plain))->toBeNull()
        ->and(Activity::query()->where('event', 'integration_token.revoked')->exists())->toBeTrue();
    $this->getJson('/api/v1/integration-tokens')->assertJsonCount(0, 'data');
    $this->deleteJson('/api/v1/integration-tokens/'.$res->json('data.id'))->assertNotFound();
});

it('does not let the token endpoint revoke a human user', function () {
    Sanctum::actingAs(userWithRole('super_admin'));

    $this->deleteJson('/api/v1/integration-tokens/'.userWithRole('hr_admin')->public_id)->assertNotFound();
});

it('forbids integration token endpoints without system.configure', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('hr_admin', 'payroll_officer'));

    $this->json($method, $uri, ['name' => 'X', 'abilities' => ['leave.read']])->assertForbidden();
})->with([
    ['get', '/api/v1/integration-tokens'],
    ['post', '/api/v1/integration-tokens'],
    ['delete', '/api/v1/integration-tokens/00000000-0000-0000-0000-000000000000'],
]);

it('manages tokens from the web page and shows the token only once', function () {
    $admin = userWithRole('super_admin');

    $this->actingAs($admin)->get(route('settings.api-tokens.index'))->assertOk()->assertSee('Buat token');

    $this->post(route('settings.api-tokens.store'), ['name' => 'HRIS Lama', 'abilities' => ['employees.read'], 'expires_in_days' => 10])
        ->assertRedirect(route('settings.api-tokens.index'))->assertSessionHas('plain_token');
    $this->get(route('settings.api-tokens.index'))->assertSee('HRIS Lama')->assertSee('hanya ditampilkan sekali');
    $this->get(route('settings.api-tokens.index'))->assertDontSee('hanya ditampilkan sekali');

    $service = User::role('integration')->sole();
    $this->delete(route('settings.api-tokens.destroy', $service->public_id))->assertRedirect();
    expect($service->tokens()->count())->toBe(0)->and($service->fresh()->is_active)->toBeFalse();

    $this->post(route('settings.api-tokens.store'), ['name' => '', 'abilities' => ['root']])->assertSessionHasErrors(['name', 'abilities.0']);
});

it('forbids the token page without system.configure', function () {
    $this->actingAs(userWithRole('hr_admin'))->get(route('settings.api-tokens.index'))->assertForbidden();
});

it('rejects tokens of a deactivated user and gives login tokens a 30 day expiry', function () {
    $user = userWithRole('hr_admin');
    $user->update(['password' => 'rahasia-123']);

    $login = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'rahasia-123'])->assertOk();
    expect(PersonalAccessToken::findToken($login->json('data.token'))->expires_at->isSameDay(now()->addDays(30)))->toBeTrue();

    $user->forceFill(['is_active' => false])->save();
    $this->withToken($login->json('data.token'))->getJson('/api/v1/me')->assertUnauthorized();
});
