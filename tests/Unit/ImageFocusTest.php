<?php

declare(strict_types=1);

use App\Support\ImageFocus;

it('keeps a valid focus point', function (): void {
    expect(ImageFocus::toCss('30% 75%'))->toBe('30% 75%')
        ->and(ImageFocus::toCss(' 0% 100% '))->toBe('0% 100%');
});

it('clamps values above 100 percent', function (): void {
    expect(ImageFocus::toCss('150% 999%'))->toBe('100% 100%');
});

it('falls back to the center for empty or unsafe values', function (?string $focus): void {
    expect(ImageFocus::toCss($focus))->toBe(ImageFocus::DEFAULT);
})->with([
    'null' => [null],
    'empty' => [''],
    'keyword' => ['top'],
    'css injection' => ['50% 50%; background: url(x)'],
]);

it('converts between css and a point', function (): void {
    expect(ImageFocus::toPoint('30% 75%'))->toBe([30, 75])
        ->and(ImageFocus::toPoint('bukan fokus'))->toBe([50, 50])
        ->and(ImageFocus::fromPoint(33.6, -5))->toBe('34% 0%')
        ->and(ImageFocus::fromPoint(120, 100))->toBe('100% 100%');
});
