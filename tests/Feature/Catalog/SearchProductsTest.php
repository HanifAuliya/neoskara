<?php

declare(strict_types=1);

use App\Actions\Catalog\ProductFilter;
use App\Actions\Catalog\SearchProducts;
use App\Enums\ProductSort;
use App\Models\Collection;
use App\Models\Product;

/**
 * @return list<string>
 */
function searchNames(ProductFilter $filter): array
{
    return app(SearchProducts::class)->handle($filter)->getCollection()->pluck('name')->all();
}

it('only lists active, published products', function (): void {
    catalogProduct(['name' => 'Tampil']);
    catalogProduct(['name' => 'Nonaktif', 'is_active' => false]);
    catalogProduct(['name' => 'Belum terbit', 'published_at' => now()->addDay()]);
    catalogProduct(['name' => 'Terhapus'])->delete();

    expect(searchNames(new ProductFilter))->toBe(['Tampil']);
});

it('filters by category including sub categories', function (): void {
    $kaos = catalogCategory('kaos');
    $child = catalogCategory('kaos-lengan-panjang');
    $child->update(['parent_id' => $kaos->id]);

    catalogProduct(['name' => 'Kaos', 'category_id' => $kaos->id]);
    catalogProduct(['name' => 'Kaos panjang', 'category_id' => $child->id]);
    catalogProduct(['name' => 'Celana', 'category_id' => catalogCategory('celana')->id]);

    expect(searchNames(new ProductFilter(categoryIds: [$kaos->id, $child->id])))
        ->toEqualCanonicalizing(['Kaos', 'Kaos panjang']);
});

it('filters by collection', function (): void {
    $collection = Collection::factory()->create();
    $inCollection = catalogProduct(['name' => 'Kampanye']);
    catalogProduct(['name' => 'Biasa']);
    $collection->products()->attach($inCollection);

    expect(searchNames(new ProductFilter(collectionId: $collection->id)))->toBe(['Kampanye']);
});

it('filters by size and skips sold out variants of that size', function (): void {
    catalogProduct(['name' => 'Ada XL'], [['XL', 'hitam', 150000, 2]]);
    catalogProduct(['name' => 'XL habis'], [['XL', 'hitam', 150000, 0], ['M', 'hitam', 150000, 4]]);
    catalogProduct(['name' => 'Hanya M'], [['M', 'hitam', 150000, 4]]);

    expect(searchNames(new ProductFilter(sizes: ['XL'])))->toBe(['Ada XL']);
});

it('filters to products that still have stock', function (): void {
    catalogProduct(['name' => 'Ada stok'], [['M', 'hitam', 150000, 0], ['L', 'hitam', 150000, 1]]);
    catalogProduct(['name' => 'Habis'], [['M', 'hitam', 150000, 0]]);

    expect(searchNames(new ProductFilter(inStock: true)))->toBe(['Ada stok'])
        ->and(searchNames(new ProductFilter))->toHaveCount(2);
});

it('filters by color', function (): void {
    catalogProduct(['name' => 'Hitam'], [['M', 'hitam', 150000, 2]]);
    catalogProduct(['name' => 'Navy'], [['M', 'navy', 150000, 2]]);

    expect(searchNames(new ProductFilter(colors: ['navy'])))->toBe(['Navy']);
});

it('requires one variant to match size and color together', function (): void {
    // Punya XL (navy) dan hitam (M), tapi tidak ada XL hitam.
    catalogProduct(['name' => 'Campur'], [['XL', 'navy', 150000, 2], ['M', 'hitam', 150000, 2]]);
    catalogProduct(['name' => 'XL hitam'], [['XL', 'hitam', 150000, 2]]);

    expect(searchNames(new ProductFilter(sizes: ['XL'], colors: ['hitam'])))->toBe(['XL hitam']);
});

it('filters by price range', function (): void {
    catalogProduct(['name' => 'Murah'], [['M', 'hitam', 100000, 1]]);
    catalogProduct(['name' => 'Sedang'], [['M', 'hitam', 200000, 1]]);
    catalogProduct(['name' => 'Mahal'], [['M', 'hitam', 400000, 1]]);

    expect(searchNames(new ProductFilter(minPrice: 150000, maxPrice: 300000)))->toBe(['Sedang']);
});

it('searches by keyword in name and description, treating wildcards literally', function (): void {
    catalogProduct(['name' => 'Hoodie Zip', 'description' => 'Hangat']);
    catalogProduct(['name' => 'Kaos', 'description' => 'Cocok dipadu dengan hoodie']);
    catalogProduct(['name' => 'Celana', 'description' => 'Diskon 100%']);

    expect(searchNames(new ProductFilter(search: 'hoodie')))->toEqualCanonicalizing(['Hoodie Zip', 'Kaos'])
        ->and(searchNames(new ProductFilter(search: '%')))->toBe(['Celana']);
});

it('sorts by newest, price ascending and price descending', function (): void {
    catalogProduct(['name' => 'Lama', 'published_at' => now()->subDays(3)], [['M', 'hitam', 300000, 1]]);
    catalogProduct(['name' => 'Baru', 'published_at' => now()->subDay()], [['M', 'hitam', 200000, 1]]);
    // Harga terendah varian yang dipakai untuk urutan.
    catalogProduct(['name' => 'Tengah', 'published_at' => now()->subDays(2)], [['M', 'hitam', 100000, 1], ['L', 'hitam', 500000, 1]]);

    expect(searchNames(new ProductFilter(sort: ProductSort::Newest)))->toBe(['Baru', 'Tengah', 'Lama'])
        ->and(searchNames(new ProductFilter(sort: ProductSort::PriceAsc)))->toBe(['Tengah', 'Baru', 'Lama'])
        ->and(searchNames(new ProductFilter(sort: ProductSort::PriceDesc)))->toBe(['Lama', 'Baru', 'Tengah']);
});

it('paginates results', function (): void {
    foreach (range(1, 3) as $i) {
        catalogProduct(['name' => "Produk {$i}"]);
    }

    $page = app(SearchProducts::class)->handle(new ProductFilter, perPage: 2);

    expect($page->total())->toBe(3)->and($page->count())->toBe(2)->and($page->lastPage())->toBe(2);
});

it('eager loads card relations without N+1 queries', function (): void {
    foreach (range(1, 5) as $i) {
        catalogProduct(['name' => "Produk {$i}"], [['M', 'hitam', 150000, 1], ['L', 'navy', 150000, 1]]);
    }

    // preventLazyLoading aktif di test: akses relasi yang belum di-load akan melempar exception.
    $products = app(SearchProducts::class)->handle(new ProductFilter)->getCollection();

    $products->each(function (Product $product): void {
        $product->colorLabel();
        $product->primaryImage();
        $product->category->slug;
    });

    expect($products)->toHaveCount(5);
});

it('sanitizes raw query string input', function (): void {
    $filter = ProductFilter::fromInput(
        sizes: 'XL',
        colors: ['hitam', ['nested'], '', 'hitam'],
        minPrice: '300000',
        maxPrice: '100000',
        search: '   kaos  ',
        sort: 'tidak-ada',
    );

    expect($filter->sizes)->toBe([])
        ->and($filter->colors)->toBe(['hitam'])
        ->and($filter->minPrice)->toBe(100000)
        ->and($filter->maxPrice)->toBe(300000)
        ->and($filter->search)->toBe('kaos')
        ->and($filter->sort)->toBe(ProductSort::Newest)
        ->and(ProductFilter::fromInput(minPrice: '-5', maxPrice: 'abc')->minPrice)->toBeNull();
});
