<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Koleksi Volume 2 "Parisj Van Borneo" dari folder katalog Hanif (foto produk + foto model).
 * Harga mengikuti mockup (Rp299.000); stok, bahan, dan berat masih contoh sampai dikonfirmasi.
 * Terpisah dari CatalogSeeder supaya test tetap memakai katalog kecil yang sudah dikenal.
 */
class PvbCatalogSeeder extends Seeder
{
    private const int PRICE = 299000;

    public function run(): void
    {
        $categories = $this->categories();
        $black = Color::query()->updateOrCreate(['slug' => 'hitam'], ['name' => 'Hitam', 'hex_code' => '#111111', 'sort_order' => 1]);
        $sizes = [];
        foreach (['S', 'M', 'L', 'XL', 'XXL', 'ALL'] as $index => $code) {
            $sizes[$code] = Size::query()->updateOrCreate(['code' => $code], ['sort_order' => $index + 1]);
        }

        $sync = [];

        foreach ($this->products() as $index => $data) {
            $oneSize = $data['category'] === 'topi';
            $product = Product::query()->updateOrCreate(['slug' => $data['slug']], [
                'category_id' => $categories[$data['category']]->id,
                'name' => $data['name'],
                'description' => $data['description'],
                'material' => 'Detail bahan menyusul.',
                'care_instructions' => "Cuci terbalik dengan air dingin.\nJangan disetrika langsung di bagian sablon atau bordir.\nJemur di tempat teduh.",
                'base_price' => self::PRICE,
                'badge' => null,
                'is_active' => true,
                'published_at' => Carbon::parse($data['published_at']),
            ]);

            foreach ($oneSize ? ['ALL'] : ['S', 'M', 'L', 'XL', 'XXL'] as $code) {
                $variant = $product->variants()->withTrashed()->updateOrCreate(
                    ['color_id' => $black->id, 'size_id' => $sizes[$code]->id],
                    [
                        'sku' => "NSK-PVB-{$data['sku']}-HITAM-{$code}",
                        'price' => self::PRICE,
                        'compare_at_price' => null,
                        'stock' => 10,
                        'weight_grams' => $data['weight_grams'],
                    ],
                );

                if ($variant->trashed()) {
                    $variant->restore();
                }
            }

            $product->images()->delete();
            foreach ($data['images'] as $order => $image) {
                $product->images()->create([
                    'color_id' => $black->id,
                    'path' => $image['path'],
                    'alt' => $image['alt'],
                    'focus' => '50% 50%',
                    'sort_order' => $order,
                ]);
            }

            $sync[$product->id] = ['sort_order' => $index];
        }

        $collection = Collection::query()->updateOrCreate(['slug' => 'parisj-van-borneo'], [
            'name' => 'Parisj Van Borneo',
            'description' => 'Volume 2 Neoskara. Kaos, jersey, outer, celana, dan topi bertema Parisj Van Borneo.',
            'banner_path' => 'images/products/pvb/suit-3.jpg',
            'banner_alt' => 'Model memakai jas Parisj Van Borneo di jalanan kota tua',
            'banner_focus' => '50% 35%',
            'is_featured' => true,
            'released_at' => Carbon::parse('2026-12-20 10:00:00'),
        ]);
        $collection->products()->sync($sync);
    }

    /**
     * @return array<string, Category>
     */
    private function categories(): array
    {
        $result = [];
        $names = ['kaos' => 'Kaos', 'jersey-polo' => 'Jersey & Polo', 'outer' => 'Outer', 'celana' => 'Celana', 'topi' => 'Topi'];

        foreach ($names as $slug => $name) {
            $result[$slug] = Category::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => count($result) + 1,
            ]);
        }

        return $result;
    }

    /**
     * @return list<array{slug: string, sku: string, name: string, category: string, weight_grams: int, published_at: string, description: string, images: list<array{path: string, alt: string}>}>
     */
    private function products(): array
    {
        return [
            [
                'slug' => 'boxy-shirt-parisj-van-borneo',
                'sku' => 'BXS',
                'name' => 'Boxy Shirt Parisj Van Borneo',
                'category' => 'kaos',
                'weight_grams' => 230,
                'published_at' => '2026-12-20 10:00:00',
                'description' => 'Kaos boxy hitam dengan tulisan Neoskara Indonesia di dada dan sablon Parisj Van Borneo di punggung.',
                'images' => [
                    ['path' => 'images/products/pvb/boxy-shirt-front.jpg', 'alt' => 'Foto produk Boxy Shirt Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/boxy-shirt-back.jpg', 'alt' => 'Foto produk Boxy Shirt Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/boxy-shirt-1.jpg', 'alt' => 'Potret Malam dengan Kaos Tipografi Borneo, memakai kaos boxy Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/boxy-shirt-2.jpg', 'alt' => 'Pria Berkaus Hitam di Malam Kota, memakai kaos boxy Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/boxy-shirt-3.jpg', 'alt' => 'Senyum Malam di Jalan Kota, memakai kaos boxy Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/boxy-shirt-4.jpg', 'alt' => 'Tatapan Malam di Jalan Kota, memakai kaos boxy Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/boxy-shirt-5.jpg', 'alt' => 'Tawa di Jalan Malam, memakai kaos boxy Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'undershirt-parisj-van-borneo',
                'sku' => 'UDS',
                'name' => 'Undershirt Parisj Van Borneo',
                'category' => 'kaos',
                'weight_grams' => 200,
                'published_at' => '2026-12-19 10:00:00',
                'description' => 'Kaos tanpa lengan hitam dengan logo kecil di dada dan tulisan Parisj Van Borneo di punggung.',
                'images' => [
                    ['path' => 'images/products/pvb/undershirt-front.jpg', 'alt' => 'Foto produk Undershirt Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/undershirt-back.jpg', 'alt' => 'Foto produk Undershirt Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/undershirt-1.jpg', 'alt' => 'Malam di Dermaga dengan Pantulan Cahaya, memakai kaos tanpa lengan Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/undershirt-2.jpg', 'alt' => 'Potret Flash Malam di Dermaga, memakai kaos tanpa lengan Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/undershirt-3.jpg', 'alt' => 'Potret Malam di Dermaga Berair, memakai kaos tanpa lengan Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/undershirt-4.jpg', 'alt' => 'Tawa Bersama di Tepi Air Malam, memakai kaos tanpa lengan Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'hoodie-parisj-van-borneo',
                'sku' => 'HDP',
                'name' => 'Hoodie Parisj Van Borneo',
                'category' => 'outer',
                'weight_grams' => 650,
                'published_at' => '2026-12-18 10:00:00',
                'description' => 'Hoodie zip hitam dengan logo X besar, tulisan NSKR, dan sablon Parisj Van Borneo di lengan dan tudung.',
                'images' => [
                    ['path' => 'images/products/pvb/hoodie-front.jpg', 'alt' => 'Foto produk Hoodie Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/hoodie-back.jpg', 'alt' => 'Foto produk Hoodie Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/hoodie-1.jpg', 'alt' => 'Hoodie Borneo di Jalanan Malam, memakai hoodie zip Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/hoodie-2.jpg', 'alt' => 'Potret Hoodie Parisj di Malam Hari, memakai hoodie zip Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/hoodie-3.jpg', 'alt' => 'Potret Mode Jalanan Malam Hari, memakai hoodie zip Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/hoodie-4.jpg', 'alt' => 'Potret Streetwear Malam Hari, memakai hoodie zip Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/hoodie-5.jpg', 'alt' => 'Potret Streetwear Malam di Trotoar, memakai hoodie zip Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'cap-parisj-van-borneo',
                'sku' => 'CAP',
                'name' => 'Cap Parisj Van Borneo',
                'category' => 'topi',
                'weight_grams' => 150,
                'published_at' => '2026-12-17 10:00:00',
                'description' => 'Topi hitam dengan bordir PVB Parisj Van Borneo di depan dan BFC di samping.',
                'images' => [
                    ['path' => 'images/products/pvb/cap-front.jpg', 'alt' => 'Foto produk Cap Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/cap-back.jpg', 'alt' => 'Foto produk Cap Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/cap-1.jpg', 'alt' => 'Canda Streetwear di Hutan Berkabut, memakai topi Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/cap-2.jpg', 'alt' => 'Gaya Streetwear di Hutan Berkabut, memakai topi Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/cap-3.jpg', 'alt' => 'Langkah Sunyi di Hutan Berkabut, memakai topi Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/cap-4.jpg', 'alt' => 'Potret Berkabut dengan Topi Hitam, memakai topi Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/cap-5.jpg', 'alt' => 'Potret Kabut Hutan dengan Topi Paris, memakai topi Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'polo-parisj-van-borneo',
                'sku' => 'PLO',
                'name' => 'Polo Parisj Van Borneo',
                'category' => 'jersey-polo',
                'weight_grams' => 260,
                'published_at' => '2026-12-16 10:00:00',
                'description' => 'Polo hitam berkerah dengan resleting pendek, logo di dada, dan tulisan Parisj Van Borneo di punggung.',
                'images' => [
                    ['path' => 'images/products/pvb/polo-front.jpg', 'alt' => 'Foto produk Polo Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/polo-back.jpg', 'alt' => 'Foto produk Polo Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/polo-1.jpg', 'alt' => 'Dua Sahabat dalam Gaya Streetwear Retro, memakai polo Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/polo-2.jpg', 'alt' => 'Gaya Jalanan di Bawah Mendung, memakai polo Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/polo-3.jpg', 'alt' => 'Potret Hijab Barabai FC di Jalanan, memakai polo Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/polo-4.jpg', 'alt' => 'Potret Jalanan Gang Kota Tua, memakai polo Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/polo-5.jpg', 'alt' => 'Potret Santai di Jalan Kampung, memakai polo Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'jersey-parisj-van-borneo',
                'sku' => 'JRS',
                'name' => 'Jersey Parisj Van Borneo',
                'category' => 'jersey-polo',
                'weight_grams' => 220,
                'published_at' => '2026-12-15 10:00:00',
                'description' => 'Jersey hitam bermotif dengan aksen kotak-kotak merah di lengan dan tulisan Neoskara di dada.',
                'images' => [
                    ['path' => 'images/products/pvb/jersey-front.jpg', 'alt' => 'Foto produk Jersey Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/jersey-back.jpg', 'alt' => 'Foto produk Jersey Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/jersey-1.jpg', 'alt' => 'Juggling Bola di Lapangan Malam, memakai jersey Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/jersey-2.jpg', 'alt' => 'Pemain Bola di Lapangan Malam Hari, memakai jersey Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/jersey-3.jpg', 'alt' => 'Perayaan Gemilang di Lapangan Malam, memakai jersey Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/jersey-4.jpg', 'alt' => 'Sepak Bola Malam dengan #SAVEMERATUS, memakai jersey Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'suit-parisj-van-borneo',
                'sku' => 'SUT',
                'name' => 'Suit Parisj Van Borneo',
                'category' => 'outer',
                'weight_grams' => 700,
                'published_at' => '2026-12-14 10:00:00',
                'description' => 'Jas hitam dengan detail Parisj Van Borneo, untuk tampil rapi dengan gaya Neoskara.',
                'images' => [
                    ['path' => 'images/products/pvb/suit-front.jpg', 'alt' => 'Foto produk Suit Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/suit-1.jpg', 'alt' => 'Jaket Hitam Parij Van Borneo, memakai jas Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/suit-2.jpg', 'alt' => 'Menapaki Tangga di Kota Tua, memakai jas Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/suit-3.jpg', 'alt' => 'Potret Jalanan Gaya Vintage di Kota Tua, memakai jas Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/suit-4.jpg', 'alt' => 'Potret Pasangan Bergaya di Jalanan Vintage, memakai jas Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/suit-5.jpg', 'alt' => 'Pria Bergaya di Gang Kota Tua, memakai jas Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'long-sleeve-parisj-van-borneo',
                'sku' => 'LSV',
                'name' => 'Long Sleeve Parisj Van Borneo',
                'category' => 'kaos',
                'weight_grams' => 300,
                'published_at' => '2026-12-13 10:00:00',
                'description' => 'Kaos lengan panjang hitam dengan emblem di dada dan tulisan Parisj Van Borneo di sepanjang lengan.',
                'images' => [
                    ['path' => 'images/products/pvb/long-sleeve-front.jpg', 'alt' => 'Foto produk Long Sleeve Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/long-sleeve-back.jpg', 'alt' => 'Foto produk Long Sleeve Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/long-sleeve-1.jpg', 'alt' => 'Langkah Mode di Hutan Berkabut, memakai kaos lengan panjang Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/long-sleeve-2.jpg', 'alt' => 'Menunjuk Ceria di Hutan Berkabut, memakai kaos lengan panjang Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/long-sleeve-3.jpg', 'alt' => 'Pendaki Berpakaian Hitam di Hutan Berkabut, memakai kaos lengan panjang Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/long-sleeve-4.jpg', 'alt' => 'Pendakian Berkabut Penuh Semangat, memakai kaos lengan panjang Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/long-sleeve-5.jpg', 'alt' => 'Potret Sweatshirt Parisj di Hutan Berkabut, memakai kaos lengan panjang Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'jorts-parisj-van-borneo',
                'sku' => 'JRT',
                'name' => 'Jorts Parisj Van Borneo',
                'category' => 'celana',
                'weight_grams' => 400,
                'published_at' => '2026-12-12 10:00:00',
                'description' => 'Celana pendek hitam model jorts dengan tulisan NSKR dan Parisj Van Borneo.',
                'images' => [
                    ['path' => 'images/products/pvb/jorts-front.jpg', 'alt' => 'Foto produk Jorts Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/jorts-back.jpg', 'alt' => 'Foto produk Jorts Parisj Van Borneo tampak belakang'],
                ],
            ],
            [
                'slug' => 'short-pants-parisj-van-borneo',
                'sku' => 'SHP',
                'name' => 'Short Pants Parisj Van Borneo',
                'category' => 'celana',
                'weight_grams' => 300,
                'published_at' => '2026-12-11 10:00:00',
                'description' => 'Celana pendek hitam dengan tulisan Neoskara di kaki kiri, pinggang karet dengan tali.',
                'images' => [
                    ['path' => 'images/products/pvb/short-pants-front.jpg', 'alt' => 'Foto produk Short Pants Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/short-pants-back.jpg', 'alt' => 'Foto produk Short Pants Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/short-pants-1.jpg', 'alt' => 'Gaya Streetwear Neoskára Saat Senja, memakai celana pendek Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/short-pants-2.jpg', 'alt' => 'Menuju Senja di Dermaga Borneo, memakai celana pendek Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/short-pants-3.jpg', 'alt' => 'Pemuda Motor di Tepi Sungai Senja, memakai celana pendek Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/short-pants-4.jpg', 'alt' => 'Potret Jalanan Senja di Tepi Sungai, memakai celana pendek Parisj Van Borneo'],
                    ['path' => 'images/products/pvb/short-pants-5.jpg', 'alt' => 'Senja di Tepi Sungai Borneo, memakai celana pendek Parisj Van Borneo'],
                ],
            ],
            [
                'slug' => 'loose-pants-parisj-van-borneo',
                'sku' => 'LSP',
                'name' => 'Loose Pants Parisj Van Borneo',
                'category' => 'celana',
                'weight_grams' => 450,
                'published_at' => '2026-12-10 10:00:00',
                'description' => 'Celana panjang longgar hitam dengan tali putih, logo Neoskara di paha, dan emblem di kaki.',
                'images' => [
                    ['path' => 'images/products/pvb/loose-pants-front.jpg', 'alt' => 'Foto produk Loose Pants Parisj Van Borneo tampak depan'],
                    ['path' => 'images/products/pvb/loose-pants-back.jpg', 'alt' => 'Foto produk Loose Pants Parisj Van Borneo tampak belakang'],
                    ['path' => 'images/products/pvb/loose-pants-1.jpg', 'alt' => 'Gaya Jalanan Neoskara di Kota Tua, memakai celana panjang Parisj Van Borneo'],
                ],
            ],
        ];
    }
}
