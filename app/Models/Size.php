<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SizeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property int $sort_order
 */
class Size extends Model
{
    /** @use HasFactory<SizeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'sort_order'];

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @param  Builder<Size>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order');
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }
}
