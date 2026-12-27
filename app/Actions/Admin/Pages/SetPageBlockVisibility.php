<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;

final class SetPageBlockVisibility
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    public function handle(Page $page, string $blockId, bool $visible): Page
    {
        return $this->changeDraft->handle($page, function (array $blocks) use ($blockId, $visible): array {
            $index = ChangeDraft::indexOf($blocks, $blockId);
            if ($index !== null) {
                $blocks[$index]['visible'] = $visible;
            }

            return $blocks;
        });
    }
}
