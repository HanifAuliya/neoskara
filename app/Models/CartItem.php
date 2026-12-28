<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $cart_id
 * @property int $product_variant_id
 * @property int $quantity
 * @property-read Cart $cart
 * @property-read ProductVariant|null $variant
 */
class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_variant_id', 'quantity'];

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Varian yang sudah di-soft delete tetap dimuat, supaya keranjang bisa menampilkan "tidak tersedia".
     *
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    protected function casts(): array
    {
        return [
            'cart_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
        ];
    }
}
