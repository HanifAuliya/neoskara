<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SizeChartFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ukuran pakaian untuk panduan ukuran (cm). Milik kategori (bawaan) atau satu produk (menimpa bawaan).
 *
 * @property int $id
 * @property int|null $category_id
 * @property int|null $product_id
 * @property int $size_id
 * @property int|null $chest_cm
 * @property int|null $waist_cm
 * @property int|null $length_cm
 * @property int|null $sleeve_cm
 */
class SizeChart extends Model
{
    /** @use HasFactory<SizeChartFactory> */
    use HasFactory;

    public const array MEASUREMENTS = ['chest_cm', 'waist_cm', 'length_cm', 'sleeve_cm'];

    protected $fillable = ['category_id', 'product_id', 'size_id', 'chest_cm', 'waist_cm', 'length_cm', 'sleeve_cm'];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Size, $this>
     */
    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'product_id' => 'integer',
            'size_id' => 'integer',
            'chest_cm' => 'integer',
            'waist_cm' => 'integer',
            'length_cm' => 'integer',
            'sleeve_cm' => 'integer',
        ];
    }
}
