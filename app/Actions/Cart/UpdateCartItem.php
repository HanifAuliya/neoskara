<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class UpdateCartItem
{
    public function __construct(private CartQuantityRules $rules) {}

    /**
     * Baris dicari di dalam keranjang ini saja, jadi id baris milik keranjang lain dianggap tidak ada.
     *
     * @throws ModelNotFoundException<CartItem>
     * @throws ValidationException
     */
    public function handle(Cart $cart, int $itemId, int $quantity): CartItem
    {
        return DB::transaction(function () use ($cart, $itemId, $quantity): CartItem {
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($itemId)
                ->with(['variant' => fn ($query) => $query->with('product')])
                ->lockForUpdate()
                ->firstOrFail();

            $this->rules->assertAllowed($item->variant, $quantity);

            $item->quantity = $quantity;
            $item->save();
            $cart->touch();

            return $item;
        });
    }
}
