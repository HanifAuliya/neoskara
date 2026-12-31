<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\ProductSort;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class SearchProducts
{
    /** Relasi yang dibutuhkan kartu produk; dipakai juga oleh Action katalog lain. */
    public const array CARD_RELATIONS = ['category', 'variants.color', 'images'];

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(ProductFilter $filter, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->active()
            ->with(self::CARD_RELATIONS)
            ->withMin('variants as min_price', 'price');

        if ($filter->categoryIds !== []) {
            $query->whereIn('category_id', $filter->categoryIds);
        }

        if ($filter->collectionId !== null) {
            $query->whereHas('collections', fn (Builder $q) => $q->whereKey($filter->collectionId));
        }

        if ($filter->search !== null) {
            // "!" sebagai karakter escape karena sama perilakunya di MySQL dan SQLite (test).
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filter->search).'%';
            $query->where(fn (Builder $q) => $q
                ->whereRaw("name like ? escape '!'", [$term])
                ->orWhereRaw("description like ? escape '!'", [$term]));
        }

        if ($filter->inStock) {
            $query->whereHas('variants', fn (Builder $variant) => $variant->where('stock', '>', 0));
        }

        if ($filter->sizes !== [] || $filter->colors !== [] || $filter->minPrice !== null || $filter->maxPrice !== null) {
            // Satu varian harus memenuhi semua syarat sekaligus (mis. ukuran XL dan warna hitam di rentang harga).
            // Saat menyaring ukuran, varian yang habis tidak dihitung supaya hasilnya benar-benar bisa dibeli.
            $query->whereHas('variants', function (Builder $variant) use ($filter): void {
                $variant
                    ->when($filter->sizes !== [], fn (Builder $q) => $q->where('stock', '>', 0))
                    ->when($filter->sizes !== [], fn (Builder $q) => $q->whereHas('size', fn (Builder $s) => $s->whereIn('code', $filter->sizes)))
                    ->when($filter->colors !== [], fn (Builder $q) => $q->whereHas('color', fn (Builder $c) => $c->whereIn('slug', $filter->colors)))
                    ->when($filter->minPrice !== null, fn (Builder $q) => $q->where('price', '>=', $filter->minPrice))
                    ->when($filter->maxPrice !== null, fn (Builder $q) => $q->where('price', '<=', $filter->maxPrice));
            });
        }

        match ($filter->sort) {
            ProductSort::Newest => $query->latest('published_at'),
            ProductSort::PriceAsc => $query->orderBy('min_price'),
            ProductSort::PriceDesc => $query->orderByDesc('min_price'),
        };

        return $query->orderByDesc('id')->paginate($perPage);
    }
}
