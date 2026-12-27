<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ColorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $hex_code
 * @property int $sort_order
 */
class Color extends Model
{
    /** @use HasFactory<ColorFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'hex_code', 'sort_order'];

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @param  Builder<Color>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }
}
