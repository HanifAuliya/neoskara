<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Data contoh untuk beranda sampai model produk dibuat di Tahap 2.
 * Harga masih contoh; foto diambil dari desain neoskara-ui.
 *
 * @phpstan-type Category array{slug: string, name: string}
 * @phpstan-type Product array{
 *     name: string,
 *     category: string,
 *     color: string,
 *     price: int,
 *     compare_at: int|null,
 *     image: string,
 *     image_alt: string,
 *     hover_image: string|null,
 *     hover_alt: string|null,
 *     badge: string|null,
 *     sold_out: bool,
 * }
 */
final class DummyCatalog
{
    /**
     * @return list<Category>
     */
    public static function categories(): array
    {
        return [
            ['slug' => 'kaos', 'name' => 'Kaos'],
            ['slug' => 'outer', 'name' => 'Outer'],
            ['slug' => 'celana', 'name' => 'Celana'],
        ];
    }

    /**
     * @return list<Product>
     */
    public static function latestDrop(): array
    {
        return [
            [
                'name' => 'Kaos Neoskara Indonesia',
                'category' => 'kaos',
                'color' => 'Hitam',
                'price' => 159000,
                'compare_at' => null,
                'image' => 'images/products/kaos-neoskara-indonesia.jpg',
                'image_alt' => 'Model memakai kaos hitam oversize bertuliskan Neoskara Indonesia',
                'hover_image' => null,
                'hover_alt' => null,
                'badge' => null,
                'sold_out' => false,
            ],
            [
                'name' => 'Hoodie Zip NSKR',
                'category' => 'outer',
                'color' => 'Hitam',
                'price' => 389000,
                'compare_at' => null,
                'image' => 'images/products/hoodie-zip-nskr.jpg',
                'image_alt' => 'Model memakai hoodie zip hitam dengan logo X besar dan tulisan NSKR',
                'hover_image' => null,
                'hover_alt' => null,
                'badge' => null,
                'sold_out' => false,
            ],
            [
                'name' => 'Celana Pendek Stripe',
                'category' => 'celana',
                'color' => 'Hitam garis putih',
                'price' => 179000,
                'compare_at' => null,
                'image' => 'images/products/celana-pendek-stripe.jpg',
                'image_alt' => 'Celana pendek hitam bergaris putih dipakai model',
                'hover_image' => null,
                'hover_alt' => null,
                'badge' => null,
                'sold_out' => false,
            ],
            [
                'name' => 'Kaos #SaveBorneo',
                'category' => 'kaos',
                'color' => 'Hitam',
                'price' => 169000,
                'compare_at' => null,
                'image' => 'images/products/kaos-saveborneo.jpg',
                'image_alt' => 'Kaos hitam #SaveBorneo digantung di tengah hutan yang terbakar',
                'hover_image' => 'images/lookbook/kaos-saveborneo-masker.jpg',
                'hover_alt' => 'Model bermasker gas memakai kaos #SaveBorneo, sablon di punggung',
                'badge' => 'Pre-order',
                'sold_out' => false,
            ],
        ];
    }
}
