<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\ImageFocus;
use App\Support\PublicImage;
use Database\Factories\CollectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Koleksi/drop, mis. #SAVEBORNEO.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $banner_path
 * @property string|null $banner_alt
 * @property string|null $banner_focus
 * @property bool $is_featured
 * @property Carbon|null $released_at
 */
class Collection extends Model
{
    /** @use HasFactory<CollectionFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'banner_path', 'banner_alt', 'banner_focus', 'is_featured', 'released_at'];

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /**
     * Koleksi yang sudah dirilis (atau tanpa tanggal rilis).
     *
     * @param  Builder<Collection>  $query
     */
    public function scopeReleased(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('released_at')->orWhere('released_at', '<=', now()));
    }

    /**
     * @param  Builder<Collection>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path === null ? null : PublicImage::url($this->banner_path);
    }

    public function bannerFocusCss(): string
    {
        return ImageFocus::toCss($this->banner_focus);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'released_at' => 'datetime',
        ];
    }
}
