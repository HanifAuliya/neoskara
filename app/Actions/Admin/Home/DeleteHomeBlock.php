<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Models\HomeBlock;
use App\Support\PublicImage;

final class DeleteHomeBlock
{
    public function handle(HomeBlock $block): void
    {
        $paths = SaveHomeBlock::photoPaths($block->content);
        $block->delete();

        foreach ($paths as $path) {
            PublicImage::delete($path);
        }
    }
}
