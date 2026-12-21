<?php

use App\Domain\System\Support\Totp;

it('cocok dengan vektor RFC 6238 (6 digit)', function () {
    $key = '12345678901234567890';
    expect(Totp::codeForKey($key, intdiv(59, 30)))->toBe('287082')
        ->and(Totp::codeForKey($key, intdiv(1111111109, 30)))->toBe('081804')
        ->and(Totp::codeForKey($key, intdiv(2000000000, 30)))->toBe('279037');
});

it('base32 round-trip dan secret 160 bit', function () {
    $s = Totp::generateSecret();
    expect(strlen($s))->toBe(32)->and(strlen(Totp::base32Decode($s)))->toBe(20)
        ->and(Totp::base32Encode(Totp::base32Decode($s)))->toBe($s);
});

it('toleransi ±1 step dan menolak step terpakai', function () {
    $s = Totp::generateSecret();
    $t = 1_700_000_000;
    $now = Totp::step($t);
    expect(Totp::verify($s, Totp::code($s, $now - 1), null, $t))->toBe($now - 1)
        ->and(Totp::verify($s, Totp::code($s, $now + 2), null, $t))->toBeNull()
        ->and(Totp::verify($s, Totp::code($s, $now), $now, $t))->toBeNull()
        ->and(Totp::verify($s, 'abcdef', null, $t))->toBeNull();
});
