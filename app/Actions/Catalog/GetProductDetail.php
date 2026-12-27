<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class GetProductDetail
{
    /**
     * Produk tidak aktif, belum terbit, atau terhapus dianggap tidak ada (404).
     *
     * @throws ModelNotFoundException<Product>
     */
    public function handle(string $slug): Product
    {
        return Product::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'category.sizeCharts' => fn ($query) => $query->with('size'),
                'sizeCharts' => fn ($query) => $query->with('size'),
                'variants' => fn ($query) => $query->with(['color', 'size']),
                'images',
            ])
            ->firstOrFail();
    }
}
