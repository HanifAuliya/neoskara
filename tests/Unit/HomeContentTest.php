<?php

declare(strict_types=1);

use App\Support\HomeContent;

it('drops blocks with an unknown type', function (): void {
    $blocks = [
        ['type' => 'hero', 'anchor' => null, 'settings' => [], 'content' => []],
        ['type' => 'unknown', 'anchor' => null, 'settings' => [], 'content' => []],
        ['type' => 'newsletter', 'anchor' => 'newsletter', 'settings' => [], 'content' => []],
    ];

    $types = array_column(HomeContent::onlyKnownTypes($blocks), 'type');

    expect($types)->toBe(['hero', 'newsletter']);
});

it('only ships known block types on the home page', function (): void {
    foreach (HomeContent::defaultBlocks() as $block) {
        expect(HomeContent::BLOCK_TYPES)->toContain($block['type']);
    }
});
