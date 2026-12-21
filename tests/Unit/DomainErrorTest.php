<?php

use App\Support\Exceptions\DomainError;

it('builds a 501 not-implemented error', function () {
    $e = DomainError::notImplemented('Payroll');

    expect($e->status)->toBe(501)->and($e->errorCode)->toBe('NOT_IMPLEMENTED');
});
