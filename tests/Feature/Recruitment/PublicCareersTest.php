<?php

it('shows the public careers page without login', function () {
    $this->get('/careers')->assertOk()->assertSee('Halaman karir sedang dalam pengembangan');
    $this->get('/careers/abc')->assertOk();
});

it('exposes public job API stubs without a token', function (string $method, string $uri) {
    $this->json($method, $uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['GET', '/api/v1/public/jobs'],
    ['GET', '/api/v1/public/jobs/abc'],
    ['POST', '/api/v1/public/jobs/abc/apply'],
]);

it('throttles public applications to 5 per hour per IP', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/public/jobs/abc/apply')->assertStatus(501);
    }
    $this->postJson('/api/v1/public/jobs/abc/apply')->assertStatus(429);
});
