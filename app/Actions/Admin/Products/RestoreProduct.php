<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\Product;

final class RestoreProduct
{
    public function handle(Product $product): void
    {
        $product->restore();
    }
}
