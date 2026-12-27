<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\Product;

/**
 * Soft delete: produk hilang dari toko dan CMS (kecuali filter "terhapus"),
 * tetapi barisnya tetap ada supaya pesanan lama bisa merujuknya. Foto tidak dihapus.
 */
final class DeleteProduct
{
    public function handle(Product $product): void
    {
        $product->delete();
    }
}
