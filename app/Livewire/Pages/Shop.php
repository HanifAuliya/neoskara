<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Catalog\GetFilterOptions;
use App\Actions\Catalog\ProductFilter;
use App\Actions\Catalog\SearchProducts;
use App\Enums\ProductSort;
use App\Models\Category;
use App\Models\Collection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman katalog untuk /shop, /kategori/{slug}, dan /koleksi/{slug}.
 * State filter disimpan di query string supaya tautannya bisa dibagikan.
 */
class Shop extends Component
{
    use WithPagination;

    #[Locked]
    public ?Category $category = null;

    #[Locked]
    public ?Collection $collection = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<int, string> */
    #[Url(as: 'ukuran', except: [])]
    public array $sizes = [];

    /** @var array<int, string> */
    #[Url(as: 'warna', except: [])]
    public array $colors = [];

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    #[Url(except: 'terbaru')]
    public string $sort = 'terbaru';

    #[Url(as: 'tersedia', except: false)]
    public bool $inStock = false;

    public function mount(?Category $category = null, ?Collection $collection = null): void
    {
        $this->category = $category;
        $this->collection = $collection;
    }

    public function updated(string $property): void
    {
        if (in_array(Str::before($property, '.'), ['search', 'sizes', 'colors', 'minPrice', 'maxPrice', 'sort', 'inStock'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'sizes', 'colors', 'minPrice', 'maxPrice', 'inStock');
        $this->resetPage();
    }

    public function render(SearchProducts $searchProducts, GetFilterOptions $filterOptions): View
    {
        $categoryIds = $this->categoryIds();

        $filter = ProductFilter::fromInput(
            categoryIds: $categoryIds,
            collectionId: $this->collection?->id,
            sizes: $this->sizes,
            colors: $this->colors,
            minPrice: $this->minPrice,
            maxPrice: $this->maxPrice,
            inStock: $this->inStock,
            search: $this->search,
            sort: $this->sort,
        );

        $title = $this->collection->name ?? $this->category->name ?? __('store.catalog.shop_title');
        $description = match (true) {
            $this->collection !== null => Str::limit((string) $this->collection->description, 155),
            $this->category !== null => __('store.catalog.category_description', ['name' => $this->category->name]),
            default => __('store.catalog.shop_description'),
        };

        return view('livewire.pages.shop', [
            'products' => $searchProducts->handle($filter),
            'options' => $filterOptions->handle($categoryIds, $this->collection?->id),
            'sortOptions' => ProductSort::cases(),
            'pageTitle' => $title,
            'hasFilters' => $filter->sizes !== [] || $filter->colors !== [] || $filter->minPrice !== null
                || $filter->maxPrice !== null || $filter->search !== null || $filter->inStock,
            'activeFilterCount' => count($filter->sizes) + count($filter->colors)
                + (int) ($filter->minPrice !== null || $filter->maxPrice !== null) + (int) $filter->inStock,
        ])->title($title)->layoutData(['description' => $description]);
    }

    /**
     * Kategori induk ikut menampilkan produk dari sub-kategorinya.
     *
     * @return list<int>
     */
    private function categoryIds(): array
    {
        if ($this->category === null) {
            return [];
        }

        return [$this->category->id, ...$this->category->children()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()];
    }
}
