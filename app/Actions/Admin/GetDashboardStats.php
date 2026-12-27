<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

final class GetDashboardStats
{
    public const int LOW_STOCK = 3;

    /**
     * @return array{products: int, active: int, hidden: int, sold_out_variants: int, low_stock_variants: int, categories: int, collections: int, low_stock: EloquentCollection<int, ProductVariant>}
     */
    public function handle(): array
    {
        $total = Product::query()->count();
        $active = Product::query()->active()->count();

        $variants = ProductVariant::query()->whereHas('product');

        return [
            'products' => $total,
            'active' => $active,
            'hidden' => $total - $active,
            'sold_out_variants' => (clone $variants)->where('stock', 0)->count(),
            'low_stock_variants' => (clone $variants)->whereBetween('stock', [1, self::LOW_STOCK])->count(),
            'categories' => Category::query()->count(),
            'collections' => Collection::query()->count(),
            'low_stock' => (clone $variants)
                ->where('stock', '<=', self::LOW_STOCK)
                ->with(['product', 'color', 'size'])
                ->orderBy('stock')
                ->orderBy('product_id')
                ->limit(10)
                ->get(),
        ];
    }
}
