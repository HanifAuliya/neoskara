<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\ImageFocus;
use App\Support\PublicImage;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $color_id
 * @property string $path
 * @property string $alt
 * @property string $focus
 * @property int $sort_order
 */
class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    protected $fillable = ['product_id', 'color_id', 'path', 'alt', 'focus', 'sort_order'];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Color, $this>
     */
    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function focusCss(): string
    {
        return ImageFocus::toCss($this->focus);
    }

    public function url(): string
    {
        return PublicImage::url($this->path);
    }

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'color_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
