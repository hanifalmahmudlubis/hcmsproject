<?php

use App\Models\User;

it('shows the login page to guests and redirects them away from the dashboard', function () {
    $this->get('/login')->assertOk()->assertSee(__('Masuk ke HCMS'));
    $this->get('/dashboard')->assertRedirect('/login');
});

it('logs in with valid credentials, regenerates session, and records last login', function () {
    $user = User::factory()->create(['email' => 'Budi@Demo.test', 'password' => 'rahasia-123']);

    $this->post('/login', ['email' => 'budi@demo.test', 'password' => 'rahasia-123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects a wrong password with a generic message', function () {
    User::factory()->create(['email' => 'budi@demo.test', 'password' => 'rahasia-123']);

    $this->from('/login')->post('/login', ['email' => 'budi@demo.test', 'password' => 'salah'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => __('Email atau password salah.')]);

    $this->assertGuest();
});

it('rejects inactive users with the same generic message', function () {
    User::factory()->inactive()->create(['email' => 'nonaktif@demo.test', 'password' => 'rahasia-123']);

    $this->post('/login', ['email' => 'nonaktif@demo.test', 'password' => 'rahasia-123'])
        ->assertSessionHasErrors(['email' => __('Email atau password salah.')]);

    $this->assertGuest();
});

it('rate limits login attempts to 5 per minute', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => 'x@demo.test', 'password' => 'salah']);
    }

    $this->post('/login', ['email' => 'x@demo.test', 'password' => 'salah'])->assertStatus(429);
});

it('logs out and invalidates the session', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('renders the dashboard and profile for an authenticated user', function () {
    $user = userWithRole();

    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee(__('Pengumuman'))->assertDontSee(__('Aksi cepat'));
    $this->actingAs($user)->get('/profile')->assertOk()->assertSee($user->email);
});
