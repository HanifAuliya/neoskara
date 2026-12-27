<?php

declare(strict_types=1);

use App\Support\BlockSchema;
use App\Support\HomeContent;

it('drops blocks with an unknown type when normalizing', function (): void {
    $blocks = BlockSchema::normalizeList([
        ['type' => 'hero', 'anchor' => null, 'settings' => [], 'content' => []],
        ['type' => 'unknown', 'anchor' => null, 'settings' => [], 'content' => []],
        ['type' => 'newsletter', 'anchor' => 'newsletter', 'settings' => [], 'content' => []],
        'bukan blok',
    ]);

    expect(array_column($blocks, 'type'))->toBe(['hero', 'newsletter']);
});

it('only uses known block types in the default home, header, and footer', function (): void {
    foreach ([HomeContent::defaultBlocks(), HomeContent::defaultHeaderBlocks(), HomeContent::defaultFooterBlocks()] as $blocks) {
        foreach ($blocks as $block) {
            expect(HomeContent::BLOCK_TYPES)->toContain($block['type']);
        }
    }
});

it('gives duplicated ids and anchors fresh values', function (): void {
    $blocks = BlockSchema::normalizeList([
        ['id' => 'aaaaaaaaaaaa', 'type' => 'newsletter', 'anchor' => 'promo', 'settings' => [], 'content' => []],
        ['id' => 'aaaaaaaaaaaa', 'type' => 'newsletter', 'anchor' => 'promo', 'settings' => [], 'content' => []],
    ]);

    expect($blocks[0]['id'])->not->toBe($blocks[1]['id'])
        ->and($blocks[0]['anchor'])->toBe('promo')
        ->and($blocks[1]['anchor'])->toBeNull();
});
