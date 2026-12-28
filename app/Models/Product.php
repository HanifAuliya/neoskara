<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Helper tampilan (fromPrice, isSoldOut, ...) membaca relasi `variants` dan `images`
 * yang sudah di-eager load oleh Action katalog; lazy loading dimatikan di luar production.
 *
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string|null $material
 * @property string|null $care_instructions
 * @property int $base_price
 * @property string|null $badge
 * @property bool $is_active
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property-read Category $category
 * @property-read EloquentCollection<int, ProductVariant> $variants
 * @property-read EloquentCollection<int, ProductImage> $images
 * @property-read EloquentCollection<int, Collection> $collections
 * @property-read EloquentCollection<int, SizeChart> $sizeCharts
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'material', 'care_instructions',
        'base_price', 'badge', 'is_active', 'published_at',
    ];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Size chart khusus produk ini; kosong berarti memakai size chart kategori.
     *
     * @return HasMany<SizeChart, $this>
     */
    public function sizeCharts(): HasMany
    {
        return $this->hasMany(SizeChart::class);
    }

    /**
     * @return BelongsToMany<Collection, $this>
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort_order');
    }

    /**
     * Produk yang boleh tampil di toko: aktif dan sudah terbit.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Sama dengan scope active(), untuk model yang sudah dimuat. */
    public function isAvailable(): bool
    {
        return $this->is_active
            && ! $this->trashed()
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function cheapestVariant(): ?ProductVariant
    {
        return $this->variants->sortBy('price')->first();
    }

    /** Harga "mulai dari" untuk kartu produk. */
    public function fromPrice(): int
    {
        return $this->cheapestVariant()->price ?? $this->base_price;
    }

    public function compareAtPrice(): ?int
    {
        return $this->cheapestVariant()?->compare_at_price;
    }

    public function isSoldOut(): bool
    {
        return $this->variants->isNotEmpty()
            && $this->variants->every(fn (ProductVariant $variant): bool => ! $variant->isInStock());
    }

    /**
     * Warna yang tersedia, urut sesuai urutan warna. Butuh `variants.color` di-eager load.
     *
     * @return EloquentCollection<int, Color>
     */
    public function availableColors(): EloquentCollection
    {
        $colors = $this->variants
            ->map(fn (ProductVariant $variant): Color => $variant->color)
            ->unique('id')
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        return new EloquentCollection($colors);
    }

    public function colorLabel(): string
    {
        $colors = $this->availableColors();

        return $colors->count() === 1
            ? $colors->firstOrFail()->name
            : trans_choice('store.product.color_count', $colors->count(), ['count' => $colors->count()]);
    }

    public function primaryImage(): ?ProductImage
    {
        return $this->images->first();
    }

    /** Foto kedua untuk efek hover di kartu produk. */
    public function hoverImage(): ?ProductImage
    {
        return $this->images->skip(1)->first();
    }

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'base_price' => 'integer',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
