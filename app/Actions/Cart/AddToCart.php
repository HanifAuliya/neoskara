<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Support\Cart\CartLimits;
use App\Support\Cart\CartResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Tambah varian ke keranjang saat ini (dibuat kalau belum ada). Hanya id varian dan jumlah yang
 * diterima dari browser; harga tidak pernah disimpan di keranjang. Stok tidak direservasi
 * (reservasi baru saat pesanan dibuat di Tahap 5).
 */
final readonly class AddToCart
{
    public function __construct(
        private CartResolver $carts,
        private CartLimits $limits,
        private CartQuantityRules $rules,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(int $variantId, int $quantity, string $ip): CartItem
    {
        $key = 'cart-add:'.$ip;
        $max = max(1, (int) config('cart.add_per_minute'));
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw CartQuantityRules::error(__('store.cart.throttled', ['seconds' => RateLimiter::availableIn($key)]));
        }
        RateLimiter::hit($key, 60);

        $variant = $this->find($variantId);
        // Dicek dulu sebelum keranjang dibuat, supaya permintaan yang pasti ditolak tidak membuat keranjang kosong.
        $this->rules->assertAllowed($variant, $quantity);
        /** @var ProductVariant $variant */
        $cart = $this->carts->currentOrCreate();

        $item = DB::transaction(function () use ($cart, $variant, $quantity): CartItem {
            // Kunci baris keranjang: dua klik bersamaan tidak boleh melewati batas jumlah.
            Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_variant_id', $variant->id)
                ->first();

            if ($item === null && CartItem::query()->where('cart_id', $cart->id)->count() >= $this->limits->maxLines()) {
                throw CartQuantityRules::error(__('store.cart.too_many_lines', ['max' => $this->limits->maxLines()]));
            }

            $this->rules->assertAllowed($variant, $quantity, $item->quantity ?? 0);

            if ($item === null) {
                $item = CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                ]);
            } else {
                $item->quantity += $quantity;
                $item->save();
            }

            $cart->touch();

            return $item;
        });

        $this->carts->forgetCount();

        return $item->setRelation('variant', $variant);
    }

    private function find(int $variantId): ?ProductVariant
    {
        return ProductVariant::query()
            ->whereKey($variantId)
            ->with(['product' => fn ($query) => $query->with('images'), 'color', 'size'])
            ->first();
    }
}
