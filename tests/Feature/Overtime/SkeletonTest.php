<?php

use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Overtime\Policies\OvertimeRequestPolicy;
use Illuminate\Support\Facades\Gate;

it('creates overtime requests from the factory', function () {
    expect(OvertimeRequest::factory()->create()->exists)->toBeTrue();
});

it('discovers the overtime request policy', function () {
    expect(Gate::getPolicyFor(OvertimeRequest::class))->toBeInstanceOf(OvertimeRequestPolicy::class);
});
