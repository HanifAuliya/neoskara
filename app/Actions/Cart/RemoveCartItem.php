<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;

final class RemoveCartItem
{
    /** Hanya baris di keranjang ini yang bisa dihapus; id lain diabaikan. */
    public function handle(Cart $cart, int $itemId): void
    {
        CartItem::query()->where('cart_id', $cart->id)->whereKey($itemId)->delete();
        $cart->touch();
    }
}
