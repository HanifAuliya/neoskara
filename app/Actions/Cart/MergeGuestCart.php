<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Support\Cart\CartLimits;
use Illuminate\Support\Facades\DB;

/**
 * Saat tamu masuk/daftar, isi keranjang tamu dipindah ke keranjang akun. Jumlah varian yang sama
 * dijumlahkan lalu dibatasi stok & batas per produk; varian yang tidak bisa dibeli lagi dibuang.
 * Keranjang tamu dihapus setelahnya.
 */
final readonly class MergeGuestCart
{
    public function __construct(private CartLimits $limits) {}

    public function handle(Cart $guest, User $user): Cart
    {
        return DB::transaction(function () use ($guest, $user): Cart {
            $cart = Cart::query()->createOrFirst(['user_id' => $user->id]);
            Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $existing = CartItem::query()->where('cart_id', $cart->id)->get()->keyBy('product_variant_id');
            $guestItems = CartItem::query()
                ->where('cart_id', $guest->id)
                ->with(['variant' => fn ($query) => $query->with('product')])
                ->get();

            foreach ($guestItems as $guestItem) {
                $variant = $guestItem->variant;
                if ($variant === null || ! $variant->isPurchasable()) {
                    continue;
                }

                $limit = $this->limits->limitFor($variant);
                /** @var CartItem|null $item */
                $item = $existing->get($variant->id);
                $quantity = min(($item->quantity ?? 0) + $guestItem->quantity, $limit);

                if ($item !== null) {
                    $item->quantity = max($item->quantity, $quantity);
                    $item->save();
                } elseif ($quantity > 0 && $existing->count() < $this->limits->maxLines()) {
                    $existing->put($variant->id, CartItem::query()->create([
                        'cart_id' => $cart->id,
                        'product_variant_id' => $variant->id,
                        'quantity' => $quantity,
                    ]));
                }
            }

            $guest->delete();
            $cart->touch();

            return $cart;
        });
    }
}
