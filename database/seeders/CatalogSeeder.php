<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\SizeChart;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Katalog awal Neoskara (dulu App\Support\DummyCatalog).
 * Harga, stok, bahan, dan ukuran masih contoh sampai dikonfirmasi Hanif; nanti dikelola lewat CMS admin.
 * Aman dijalankan ulang: data dicari lewat slug/kode lalu diperbarui.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->categories();
        $colors = $this->colors();
        $sizes = $this->sizes();

        $this->sizeCharts($categories, $sizes);

        $products = [];

        foreach ($this->products() as $data) {
            $product = Product::query()->updateOrCreate(['slug' => $data['slug']], [
                'category_id' => $categories[$data['category']]->id,
                'name' => $data['name'],
                'description' => $data['description'],
                'material' => $data['material'],
                'care_instructions' => $data['care'],
                'base_price' => $data['price'],
                'badge' => $data['badge'],
                'is_active' => true,
                'published_at' => Carbon::parse($data['published_at']),
            ]);

            foreach ($data['stock'] as $colorSlug => $stockBySize) {
                foreach ($stockBySize as $sizeCode => $stock) {
                    $variant = $product->variants()->withTrashed()->updateOrCreate(
                        ['color_id' => $colors[$colorSlug]->id, 'size_id' => $sizes[$sizeCode]->id],
                        [
                            'sku' => strtoupper("NSK-{$data['sku']}-{$colorSlug}-{$sizeCode}"),
                            'price' => $data['price'],
                            'compare_at_price' => $data['compare_at'],
                            'stock' => $stock,
                            'weight_grams' => $data['weight_grams'],
                        ],
                    );

                    if ($variant->trashed()) {
                        $variant->restore();
                    }
                }
            }

            $product->images()->delete();

            foreach ($data['images'] as $index => $image) {
                $product->images()->create([
                    'color_id' => $colors[$image['color']]->id,
                    'path' => $image['path'],
                    'alt' => $image['alt'],
                    'focus' => $image['focus'] ?? '50% 50%',
                    'sort_order' => $index,
                ]);
            }

            $products[$data['slug']] = $product;
        }

        $saveBorneo = Collection::query()->updateOrCreate(['slug' => 'saveborneo'], [
            'name' => '#SaveBorneo',
            'description' => 'Koleksi yang lahir dari karhutla, kebakaran hutan dan lahan yang hampir setiap kemarau menghanguskan hutan Kalimantan. Lewat kaos ini kami ingin lebih banyak orang ikut peduli dan bersuara.',
            'banner_path' => 'images/lookbook/kaos-saveborneo-hutan.jpg',
            'banner_alt' => 'Kaos #SaveBorneo tergantung di antara pohon-pohon yang hangus terbakar',
            'banner_focus' => '50% 40%',
            'is_featured' => true,
            'released_at' => Carbon::parse('2026-12-01 10:00:00'),
        ]);

        $saveBorneo->products()->sync([
            $products['kaos-saveborneo']->id => ['sort_order' => 0],
        ]);
    }

    /**
     * @return array<string, Category>
     */
    private function categories(): array
    {
        $result = [];

        foreach (['kaos' => 'Kaos', 'outer' => 'Outer', 'celana' => 'Celana'] as $slug => $name) {
            $result[$slug] = Category::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => count($result) + 1,
            ]);
        }

        return $result;
    }

    /**
     * @return array<string, Color>
     */
    private function colors(): array
    {
        $result = [];
        $colors = [
            'hitam' => ['Hitam', '#111111'],
            'hitam-putih' => ['Hitam garis putih', '#2b2b2b'],
        ];

        foreach ($colors as $slug => [$name, $hex]) {
            $result[$slug] = Color::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'hex_code' => $hex,
                'sort_order' => count($result) + 1,
            ]);
        }

        return $result;
    }

    /**
     * @return array<string, Size>
     */
    private function sizes(): array
    {
        $result = [];

        foreach (['S', 'M', 'L', 'XL', 'XXL'] as $index => $code) {
            $result[$code] = Size::query()->updateOrCreate(['code' => $code], ['sort_order' => $index + 1]);
        }

        return $result;
    }

    /**
     * Ukuran pakaian dalam cm (contoh, perlu diukur ulang dari sampel produksi).
     *
     * @param  array<string, Category>  $categories
     * @param  array<string, Size>  $sizes
     */
    private function sizeCharts(array $categories, array $sizes): void
    {
        $charts = [
            'kaos' => [
                'S' => ['chest_cm' => 100, 'length_cm' => 68, 'sleeve_cm' => 21],
                'M' => ['chest_cm' => 104, 'length_cm' => 70, 'sleeve_cm' => 22],
                'L' => ['chest_cm' => 108, 'length_cm' => 72, 'sleeve_cm' => 23],
                'XL' => ['chest_cm' => 112, 'length_cm' => 74, 'sleeve_cm' => 24],
                'XXL' => ['chest_cm' => 116, 'length_cm' => 76, 'sleeve_cm' => 25],
            ],
            'outer' => [
                'S' => ['chest_cm' => 108, 'length_cm' => 66, 'sleeve_cm' => 58],
                'M' => ['chest_cm' => 112, 'length_cm' => 68, 'sleeve_cm' => 59],
                'L' => ['chest_cm' => 116, 'length_cm' => 70, 'sleeve_cm' => 60],
                'XL' => ['chest_cm' => 120, 'length_cm' => 72, 'sleeve_cm' => 61],
                'XXL' => ['chest_cm' => 124, 'length_cm' => 74, 'sleeve_cm' => 62],
            ],
            'celana' => [
                'S' => ['waist_cm' => 70, 'length_cm' => 46],
                'M' => ['waist_cm' => 74, 'length_cm' => 47],
                'L' => ['waist_cm' => 78, 'length_cm' => 48],
                'XL' => ['waist_cm' => 82, 'length_cm' => 49],
            ],
        ];

        foreach ($charts as $categorySlug => $rows) {
            foreach ($rows as $sizeCode => $measurements) {
                SizeChart::query()->updateOrCreate(
                    ['category_id' => $categories[$categorySlug]->id, 'size_id' => $sizes[$sizeCode]->id],
                    $measurements + ['chest_cm' => null, 'waist_cm' => null, 'length_cm' => null, 'sleeve_cm' => null],
                );
            }
        }
    }

    /**
     * @return list<array{
     *     slug: string, sku: string, name: string, category: string, price: int, compare_at: int|null,
     *     badge: string|null, published_at: string, weight_grams: int, description: string,
     *     material: string, care: string,
     *     stock: array<string, array<string, int>>,
     *     images: list<array{path: string, alt: string, color: string, focus?: string}>,
     * }>
     */
    private function products(): array
    {
        $care = "Cuci terbalik dengan air dingin.\nJangan dikucek atau disetrika langsung di bagian sablon.\nJemur di tempat teduh.";

        return [
            [
                'slug' => 'kaos-saveborneo',
                'sku' => 'KSB',
                'name' => 'Kaos #SaveBorneo',
                'category' => 'kaos',
                'price' => 169000,
                'compare_at' => null,
                'badge' => 'Pre-order',
                'published_at' => '2026-12-01 10:00:00',
                'weight_grams' => 230,
                'description' => 'Kaos kampanye #SaveBorneo, suara kami tentang karhutla yang setiap kemarau menghanguskan hutan Kalimantan. Sablon besar di punggung, potongan oversize.',
                'material' => 'Katun combed 24s, sablon plastisol.',
                'care' => $care,
                'stock' => ['hitam' => ['S' => 20, 'M' => 20, 'L' => 20, 'XL' => 15, 'XXL' => 10]],
                'images' => [
                    ['path' => 'images/products/kaos-saveborneo.jpg', 'alt' => 'Kaos hitam #SaveBorneo digantung di tengah hutan yang terbakar', 'color' => 'hitam'],
                    ['path' => 'images/lookbook/kaos-saveborneo-masker.jpg', 'alt' => 'Model bermasker gas memakai kaos #SaveBorneo, sablon di punggung', 'color' => 'hitam', 'focus' => '50% 30%'],
                    ['path' => 'images/lookbook/kaos-saveborneo-hutan.jpg', 'alt' => 'Kaos #SaveBorneo tergantung di antara pohon-pohon yang hangus terbakar', 'color' => 'hitam', 'focus' => '50% 40%'],
                ],
            ],
            [
                'slug' => 'kaos-neoskara-indonesia',
                'sku' => 'KNI',
                'name' => 'Kaos Neoskara Indonesia',
                'category' => 'kaos',
                'price' => 159000,
                'compare_at' => null,
                'badge' => null,
                'published_at' => '2026-11-15 10:00:00',
                'weight_grams' => 220,
                'description' => 'Kaos andalan dengan tulisan Neoskara Indonesia di dada. Potongan oversize yang tetap rapi untuk dipakai harian.',
                'material' => 'Katun combed 24s, sablon plastisol.',
                'care' => $care,
                'stock' => ['hitam' => ['S' => 5, 'M' => 12, 'L' => 8, 'XL' => 0, 'XXL' => 3]],
                'images' => [
                    ['path' => 'images/products/kaos-neoskara-indonesia.jpg', 'alt' => 'Model memakai kaos hitam oversize bertuliskan Neoskara Indonesia', 'color' => 'hitam'],
                    ['path' => 'images/lookbook/kaos-neoskara-indonesia.jpg', 'alt' => 'Model memakai kaos hitam bertuliskan Neoskara Indonesia dan celana pendek bergaris', 'color' => 'hitam', 'focus' => '50% 35%'],
                ],
            ],
            [
                'slug' => 'hoodie-zip-nskr',
                'sku' => 'HZN',
                'name' => 'Hoodie Zip NSKR',
                'category' => 'outer',
                'price' => 389000,
                'compare_at' => 429000,
                'badge' => null,
                'published_at' => '2026-11-01 10:00:00',
                'weight_grams' => 650,
                'description' => 'Hoodie zip hitam dengan logo X besar dan tulisan NSKR. Hangat untuk malam di Barabai, tetap ringan dibawa nongkrong.',
                'material' => 'Fleece cotton 280 gsm, resleting logam.',
                'care' => "Cuci terbalik dengan air dingin.\nTutup resleting sebelum dicuci.\nJangan dikeringkan dengan mesin pengering.",
                'stock' => ['hitam' => ['S' => 0, 'M' => 4, 'L' => 6, 'XL' => 2, 'XXL' => 0]],
                'images' => [
                    ['path' => 'images/products/hoodie-zip-nskr.jpg', 'alt' => 'Model memakai hoodie zip hitam dengan logo X besar dan tulisan NSKR', 'color' => 'hitam'],
                    ['path' => 'images/lookbook/hoodie-zip-nskr.jpg', 'alt' => 'Model memakai hoodie zip hitam Neoskara berdiri di depan kafe pada malam hari', 'color' => 'hitam', 'focus' => '50% 35%'],
                ],
            ],
            [
                'slug' => 'celana-pendek-stripe',
                'sku' => 'CPS',
                'name' => 'Celana Pendek Stripe',
                'category' => 'celana',
                'price' => 179000,
                'compare_at' => null,
                'badge' => null,
                'published_at' => '2026-10-20 10:00:00',
                'weight_grams' => 300,
                'description' => 'Celana pendek hitam dengan garis putih di sisi. Pinggang karet dengan tali, cocok untuk main bola atau santai.',
                'material' => 'Polyester dry-fit, pinggang karet dengan tali.',
                'care' => "Cuci dengan air dingin.\nJangan memakai pemutih.\nJemur di tempat teduh.",
                'stock' => ['hitam-putih' => ['S' => 3, 'M' => 7, 'L' => 0, 'XL' => 4]],
                'images' => [
                    ['path' => 'images/products/celana-pendek-stripe.jpg', 'alt' => 'Celana pendek hitam bergaris putih dipakai model', 'color' => 'hitam-putih'],
                    ['path' => 'images/lookbook/kaos-neoskara-indonesia.jpg', 'alt' => 'Model memakai celana pendek bergaris dengan kaos Neoskara Indonesia', 'color' => 'hitam-putih', 'focus' => '50% 75%'],
                ],
            ],
        ];
    }
}
