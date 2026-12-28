<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu kombinasi warna × ukuran dari sebuah produk.
 *
 * @property int $id
 * @property int $product_id
 * @property int $color_id
 * @property int $size_id
 * @property string $sku
 * @property int $price
 * @property int|null $compare_at_price
 * @property int $stock
 * @property int $weight_grams
 * @property-read Product|null $product
 * @property-read Color $color
 * @property-read Size $size
 */
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = ['product_id', 'color_id', 'size_id', 'sku', 'price', 'compare_at_price', 'stock', 'weight_grams'];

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

    /**
     * @return BelongsTo<Size, $this>
     */
    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    /**
     * Varian boleh masuk keranjang: tidak terhapus dan produknya tampil di toko.
     * Stok dicek terpisah (lihat CartLimits). Butuh relasi `product` dimuat.
     */
    public function isPurchasable(): bool
    {
        return ! $this->trashed() && $this->product !== null && $this->product->isAvailable();
    }

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'color_id' => 'integer',
            'size_id' => 'integer',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'weight_grams' => 'integer',
        ];
    }
}
