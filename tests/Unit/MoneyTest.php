<?php

use App\Support\Money;

it('scales decimals without float', function () {
    expect(Money::scale('3.7'))->toBe(3_700_000)->and(Money::scale('0.24'))->toBe(240_000)->and(Money::scale('-1.5'))->toBe(-1_500_000)
        ->and(Money::scale(2))->toBe(2_000_000);
});

it('rounds half up away from zero', function () {
    expect(Money::mulDiv(5, 1, 2))->toBe(3)->and(Money::mulDiv(-5, 1, 2))->toBe(-3)->and(Money::mulDiv(4, 1, 3))->toBe(1)
        ->and(Money::percent(12_345_678, '1'))->toBe(123_457) // 123.456,78 → 123.457
        ->and(Money::percent(10_000_000, '3.7'))->toBe(370_000)
        ->and(Money::factor(1_000_000, '1.2'))->toBe(1_200_000);
});

it('rejects invalid decimals', function () {
    Money::scale('1,5');
})->throws(InvalidArgumentException::class);
