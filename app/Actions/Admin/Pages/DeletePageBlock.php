<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;

final class DeletePageBlock
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    /** Blok hanya hilang dari draf; versi terbit tetap sampai "Terbitkan" (bisa dibatalkan). */
    public function handle(Page $page, string $blockId): Page
    {
        return $this->changeDraft->handle($page, fn (array $blocks): array => array_values(array_filter(
            $blocks,
            fn (array $block): bool => $block['id'] !== $blockId,
        )));
    }
}
