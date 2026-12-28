<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Menutup pesanan yang belum dibayar (batal atau kedaluwarsa) dan mengembalikan stok yang
 * direservasi. Pesanan dikunci lalu statusnya dibaca ulang, jadi dua pemanggil bersamaan
 * (mis. pembeli membatalkan saat job kedaluwarsa jalan) tidak mengembalikan stok dua kali.
 */
final class ReleaseOrderStock
{
    /** @return bool false kalau pesanan sudah tidak menunggu pembayaran (tidak ada yang diubah) */
    public function handle(Order $order, OrderStatus $to, string $actor, ?string $reason = null): bool
    {
        if (! in_array($to, [OrderStatus::Cancelled, OrderStatus::Expired], true)) {
            throw new LogicException('Stok hanya dikembalikan untuk pesanan batal atau kedaluwarsa.');
        }

        return DB::transaction(function () use ($order, $to, $actor, $reason): bool {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->status->holdsReservation()) {
                return false;
            }

            $quantities = OrderItem::query()
                ->where('order_id', $locked->id)
                ->whereNotNull('product_variant_id')
                ->get()
                ->groupBy('product_variant_id')
                ->map(fn ($items): int => (int) $items->sum('quantity'))
                ->sortKeys();

            // Urut id varian, sama dengan PlaceOrder, supaya tidak deadlock.
            ProductVariant::withTrashed()->whereIn('id', $quantities->keys())->orderBy('id')->lockForUpdate()->get();
            foreach ($quantities as $variantId => $quantity) {
                ProductVariant::withTrashed()->whereKey($variantId)->increment('stock', $quantity);
            }

            $locked->stock_reserved_until = null;
            $locked->transitionTo($to, $actor, $reason);
            $order->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
