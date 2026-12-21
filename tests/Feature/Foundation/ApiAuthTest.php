<?php

use App\Models\User;

it('issues a bearer token with expiry on valid login', function () {
    $user = userWithRole('hr_admin');
    $user->update(['password' => 'rahasia-123']);

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'rahasia-123', 'device_name' => 'test'])
        ->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.id', $user->public_id)
        ->assertJsonMissingPath('data.user.password')
        ->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'name', 'email', 'roles']]]);
});

it('returns the standard error format on invalid credentials', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'nobody@demo.test', 'password' => 'x'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_FAILED')
        ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['email']]]);
});

it('returns 401 in the standard format without a token', function () {
    $this->getJson('/api/v1/me')
        ->assertStatus(401)
        ->assertExactJson(['error' => ['code' => 'UNAUTHENTICATED', 'message' => __('Sesi tidak valid atau token kedaluwarsa.'), 'details' => []]]);
});

it('returns 404 in the standard format for unknown endpoints', function () {
    $this->getJson('/api/v1/does-not-exist')->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
});

it('returns the current user with permissions and never the integer id', function () {
    $user = userWithRole('payroll_officer');
    $token = $user->createToken('t')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->public_id)
        ->assertJsonFragment(['payroll.view']);
});

it('revokes the token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('t')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});
