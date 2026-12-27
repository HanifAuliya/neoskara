<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use App\Support\PublicImage;
use InvalidArgumentException;

final class DeletePage
{
    public function handle(Page $page): void
    {
        if ($page->isSpecial()) {
            throw new InvalidArgumentException('Beranda, header, dan footer tidak bisa dihapus.');
        }

        $paths = [...ChangeDraft::photoPaths($page->draft), ...ChangeDraft::photoPaths($page->published ?? [])];
        $page->delete();

        foreach (array_unique($paths) as $path) {
            PublicImage::delete($path);
        }
    }
}
