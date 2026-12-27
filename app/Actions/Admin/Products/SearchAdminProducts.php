<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar produk di CMS: semua produk termasuk yang nonaktif, terjadwal, dan (bila diminta) terhapus.
 */
final class SearchAdminProducts
{
    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(string $search = '', ?int $categoryId = null, ?ProductStatus $status = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'images'])
            ->withCount('variants')
            ->withSum('variants as total_stock', 'stock')
            ->withMin('variants as min_price', 'price');

        $search = trim($search);
        if ($search !== '') {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->where(fn (Builder $q) => $q
                ->whereRaw("name like ? escape '!'", [$term])
                ->orWhereRaw("slug like ? escape '!'", [$term])
                ->orWhereHas('variants', fn (Builder $v) => $v->whereRaw("sku like ? escape '!'", [$term])));
        }

        if ($categoryId !== null) {
            $query->where(fn (Builder $q) => $q
                ->where('category_id', $categoryId)
                ->orWhereHas('category', fn (Builder $c) => $c->where('parent_id', $categoryId)));
        }

        match ($status) {
            null => null,
            ProductStatus::Trashed => $query->onlyTrashed(),
            ProductStatus::Inactive => $query->where('is_active', false),
            ProductStatus::Scheduled => $query->where('is_active', true)
                ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '>', now())),
            ProductStatus::Active => $query->active(),
        };

        return $query->latest('updated_at')->latest('id')->paginate($perPage);
    }
}
