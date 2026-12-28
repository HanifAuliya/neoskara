<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot barang saat dibeli. Nama, warna, ukuran, dan harga tidak ikut berubah kalau produk diubah.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property int|null $product_id
 * @property string $product_name
 * @property string $color_name
 * @property string $size_code
 * @property string $sku
 * @property int $unit_price
 * @property int $quantity
 * @property int $line_total
 * @property int $weight_grams
 * @property-read ProductVariant|null $variant
 * @property-read Product|null $product
 */
class OrderItem extends Model
{
    protected $guarded = ['*'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'product_variant_id' => 'integer',
            'product_id' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
            'weight_grams' => 'integer',
        ];
    }
}
