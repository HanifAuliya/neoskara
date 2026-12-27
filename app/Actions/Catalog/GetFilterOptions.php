<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pilihan filter di halaman katalog: hanya warna/ukuran yang dipakai produk aktif,
 * supaya pembeli tidak memilih filter yang pasti kosong.
 */
final class GetFilterOptions
{
    /**
     * @param  list<int>  $categoryIds  batasi ke kategori halaman (kosong = semua)
     * @return array{categories: Collection<int, Category>, colors: Collection<int, Color>, sizes: Collection<int, Size>}
     */
    public function handle(array $categoryIds = [], ?int $collectionId = null): array
    {
        return [
            'categories' => Category::query()->topLevel()->ordered()->get(),
            'colors' => Color::query()->whereIn('id', $this->usedBy('color_id', $categoryIds, $collectionId))->ordered()->get(),
            'sizes' => Size::query()->whereIn('id', $this->usedBy('size_id', $categoryIds, $collectionId))->ordered()->get(),
        ];
    }

    /**
     * @param  list<int>  $categoryIds
     * @return Builder<ProductVariant>
     */
    private function usedBy(string $column, array $categoryIds, ?int $collectionId): Builder
    {
        $products = Product::query()
            ->active()
            ->when($categoryIds !== [], fn (Builder $q) => $q->whereIn('category_id', $categoryIds))
            ->when($collectionId !== null, fn (Builder $q) => $q->whereIn(
                'id',
                DB::table('collection_product')->where('collection_id', $collectionId)->select('product_id'),
            ))
            ->select('id');

        return ProductVariant::query()
            ->whereIn('product_id', $products)
            ->select($column);
    }
}
