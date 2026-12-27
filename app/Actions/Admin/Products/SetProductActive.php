<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\Product;

final class SetProductActive
{
    public function handle(Product $product, bool $active): Product
    {
        $product->is_active = $active;
        // Mengaktifkan produk yang belum pernah terbit berarti terbit sekarang.
        if ($active && $product->published_at === null) {
            $product->published_at = now();
        }
        $product->save();

        return $product;
    }
}
