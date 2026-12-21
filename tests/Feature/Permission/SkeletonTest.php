<?php

use App\Domain\Permission\Models\PermissionRequest;
use App\Domain\Permission\Policies\PermissionRequestPolicy;
use Illuminate\Support\Facades\Gate;

it('creates permission requests from the factory', function () {
    expect(PermissionRequest::factory()->create()->exists)->toBeTrue();
});

it('discovers the permission request policy', function () {
    expect(Gate::getPolicyFor(PermissionRequest::class))->toBeInstanceOf(PermissionRequestPolicy::class);
});
