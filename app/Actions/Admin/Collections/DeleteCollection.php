<?php

declare(strict_types=1);

namespace App\Actions\Admin\Collections;

use App\Models\Collection;
use App\Support\PublicImage;

/**
 * Menghapus koleksi hanya melepas produknya dari koleksi; produknya sendiri tetap ada.
 */
final class DeleteCollection
{
    public function handle(Collection $collection): void
    {
        $banner = $collection->banner_path;
        $collection->delete();

        PublicImage::delete($banner);
    }
}
