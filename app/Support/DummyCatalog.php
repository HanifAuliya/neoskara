<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Data contoh untuk beranda sampai model produk dibuat di Tahap 2.
 */
final class DummyCatalog
{
    /**
     * @return list<array{name: string, category: string, price: int, compare_at: int|null, colors: int, image: string, sold_out: bool, is_new: bool}>
     */
    public static function latestDrop(): array
    {
        return [
            ['name' => 'Kaos Oversize Katun', 'category' => 'Atasan', 'price' => 149000, 'compare_at' => null, 'colors' => 4, 'image' => 'images/placeholder-product.svg', 'sold_out' => false, 'is_new' => true],
            ['name' => 'Kemeja Linen Lengan Panjang', 'category' => 'Atasan', 'price' => 329000, 'compare_at' => 399000, 'colors' => 3, 'image' => 'images/placeholder-product.svg', 'sold_out' => false, 'is_new' => true],
            ['name' => 'Celana Chino Slim', 'category' => 'Bawahan', 'price' => 299000, 'compare_at' => null, 'colors' => 2, 'image' => 'images/placeholder-product.svg', 'sold_out' => true, 'is_new' => false],
            ['name' => 'Jaket Overshirt Twill', 'category' => 'Luaran', 'price' => 459000, 'compare_at' => null, 'colors' => 2, 'image' => 'images/placeholder-product.svg', 'sold_out' => false, 'is_new' => true],
        ];
    }
}
