<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Support\Cart\CartLimits;
use Illuminate\Support\Facades\DB;

/**
 * Kalau stok turun (atau batas per produk diperkecil) di bawah jumlah di keranjang, jumlahnya
 * diturunkan ke batas itu. Varian yang habis dibiarkan (ditandai "Habis" di keranjang).
 * Stok tidak direservasi di sini.
 */
final readonly class CapCartQuantities
{
    public function __construct(private CartLimits $limits) {}

    /**
     * @return list<string> pesan untuk ditampilkan
     */
    public function handle(Cart $cart): array
    {
        return DB::transaction(function () use ($cart): array {
            $items = CartItem::query()
                ->where('cart_id', $cart->id)
                ->with(['variant' => fn ($query) => $query->with(['product', 'color', 'size'])])
                ->lockForUpdate()
                ->get();

            $notices = [];
            foreach ($items as $item) {
                $variant = $item->variant;
                if ($variant === null || ! $variant->isPurchasable() || ! $variant->isInStock()) {
                    continue;
                }

                $limit = $this->limits->limitFor($variant);
                if ($item->quantity > $limit) {
                    $item->quantity = $limit;
                    $item->save();
                    $notices[] = __('store.cart.quantity_capped', [
                        'name' => $variant->product->name ?? '',
                        'variant' => $variant->color->name.' / '.$variant->size->code,
                        'count' => $limit,
                    ]);
                }
            }

            return $notices;
        });
    }
}
