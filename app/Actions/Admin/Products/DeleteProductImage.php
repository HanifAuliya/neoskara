<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\ProductImage;
use App\Support\PublicImage;

final class DeleteProductImage
{
    public function handle(ProductImage $image): void
    {
        $path = $image->path;
        $image->delete();

        PublicImage::delete($path);
    }
}
