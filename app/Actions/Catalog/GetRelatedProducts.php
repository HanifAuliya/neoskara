<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

final class GetRelatedProducts
{
    /**
     * Produk sekategori lebih dulu, lalu produk terbaru lain sebagai pelengkap.
     *
     * @return Collection<int, Product>
     */
    public function handle(Product $product, int $limit = 4): Collection
    {
        return Product::query()
            ->active()
            ->whereKeyNot($product->id)
            ->with(SearchProducts::CARD_RELATIONS)
            ->orderByRaw('case when category_id = ? then 0 else 1 end', [$product->category_id])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }
}
