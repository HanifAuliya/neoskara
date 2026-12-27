<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;

final class SortPageBlock
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    /** Pindahkan blok ke posisi baru (0 = paling atas), hasil drag di daftar blok. */
    public function handle(Page $page, string $blockId, int $position): Page
    {
        return $this->changeDraft->handle($page, function (array $blocks) use ($blockId, $position): array {
            $index = ChangeDraft::indexOf($blocks, $blockId);
            if ($index === null) {
                return $blocks;
            }

            $block = array_splice($blocks, $index, 1);
            array_splice($blocks, max(0, min($position, count($blocks))), 0, $block);

            return $blocks;
        });
    }
}
