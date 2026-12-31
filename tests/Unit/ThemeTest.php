<?php

declare(strict_types=1);

use App\Support\Theme;

it('computes WCAG contrast ratios', function (): void {
    expect(round(Theme::contrast('#000000', '#ffffff'), 2))->toBe(21.0)
        ->and(round(Theme::contrast('#777777', '#ffffff'), 2))->toBe(4.48);
});

it('falls back to the default theme for invalid values', function (): void {
    $theme = Theme::normalize(['colors' => ['accent' => 'url(evil)', 'ink' => '#ABCDEF'], 'font_body' => 'x', 'radius' => 'lg']);

    expect($theme['colors']['accent'])->toBe('#d71920')
        ->and($theme['colors']['ink'])->toBe('#abcdef')
        ->and($theme['font_body'])->toBe('archivo')
        ->and($theme['radius'])->toBe('lg');
});

it('only outputs hex values and known presets in the CSS', function (): void {
    $css = Theme::css(Theme::normalize(['colors' => ['accent' => '#123456']]));

    expect($css)->toStartWith(':root {')
        ->toContain('--color-accent: #123456;')
        ->not->toContain('<')
        ->toEndWith('; }');
});
