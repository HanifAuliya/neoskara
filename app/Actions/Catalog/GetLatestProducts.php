<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/** Produk terbaru untuk blok "Shop" di beranda. */
final class GetLatestProducts
{
    /**
     * @return Collection<int, Product>
     */
    public function handle(int $limit = 8): Collection
    {
        return Product::query()
            ->active()
            ->with(SearchProducts::CARD_RELATIONS)
            ->latest('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
