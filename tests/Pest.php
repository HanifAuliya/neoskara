<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Produk aktif dengan varian; `$variants` berisi [kode ukuran, slug warna, harga, stok].
 *
 * @param  list<array{0: string, 1: string, 2: int, 3: int}>  $variants
 * @param  array<string, mixed>  $attributes
 */
function catalogProduct(array $attributes = [], array $variants = [['M', 'hitam', 150000, 5]]): Product
{
    $product = Product::factory()->create($attributes);

    foreach ($variants as [$sizeCode, $colorSlug, $price, $stock]) {
        ProductVariant::factory()->for($product)->create([
            'size_id' => Size::query()->firstOrCreate(['code' => $sizeCode])->id,
            'color_id' => Color::query()->firstOrCreate(['slug' => $colorSlug], ['name' => ucfirst($colorSlug), 'hex_code' => '#111111'])->id,
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    return $product;
}

function catalogCategory(string $slug): Category
{
    return Category::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
}
