<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Models\HomeBlock;

final class SetHomeBlockVisibility
{
    public function handle(HomeBlock $block, bool $visible): void
    {
        $block->is_visible = $visible;
        $block->save();
    }
}
