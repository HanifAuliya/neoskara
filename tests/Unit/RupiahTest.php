<?php

declare(strict_types=1);

use App\Support\Rupiah;

it('formats rupiah amounts with dot thousand separators', function (int $amount, string $expected): void {
    expect(Rupiah::format($amount))->toBe($expected);
})->with([
    [0, 'Rp0'],
    [500, 'Rp500'],
    [1250000, 'Rp1.250.000'],
    [-15000, '-Rp15.000'],
]);
