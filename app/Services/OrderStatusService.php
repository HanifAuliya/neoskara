<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Support\Orders\OrderNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalan mengubah status pesanan: admin (CMS), pembeli (batal), job kedaluwarsa,
 * dan nanti webhook Midtrans (Tahap 6) semuanya lewat sini, supaya aturan stok, resi, riwayat,
 * dan email selalu sama.
 *
 * Pesanan dikunci (`lockForUpdate`) dan statusnya dibaca ulang di dalam transaksi, jadi dua
 * pemanggil bersamaan (admin membatalkan saat job kedaluwarsa jalan, webhook ganda) hanya
 * berhasil sekali dan stok tidak dikembalikan dua kali.
 */
final readonly class OrderStatusService
{
    public function __construct(private OrderNotifier $notifier) {}

    /**
     * @param  string  $actor  `system`, `customer:<id>`, `admin:<id>`, nanti `midtrans`
     * @param  array{courier: string, number: string}|null  $tracking  wajib untuk status dikirim
     *
     * @throws InvalidOrderTransition
     */
    public function transition(Order $order, OrderStatus $to, string $actor, ?string $note = null, ?array $tracking = null): Order
    {
        $locked = DB::transaction(function () use ($order, $to, $actor, $note, $tracking): Order {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            if (! $from->canTransitionTo($to)) {
                throw InvalidOrderTransition::notAllowed($from, $to);
            }

            if ($to === OrderStatus::Shipped) {
                $courier = trim((string) ($tracking['courier'] ?? ''));
                $number = trim((string) ($tracking['number'] ?? ''));
                if ($courier === '' || $number === '') {
                    throw InvalidOrderTransition::trackingRequired();
                }
                $locked->tracking_courier = $courier;
                $locked->tracking_number = $number;
            }

            // Barang belum keluar gudang: batal, kedaluwarsa, atau dana dikembalikan sebelum dikirim.
            if (in_array($to, [OrderStatus::Cancelled, OrderStatus::Expired, OrderStatus::Refunded], true)) {
                $this->restock($locked);
            }

            // Stok sudah jadi milik pesanan ini; tidak ada lagi batas waktu reservasi.
            if (! $to->holdsReservation()) {
                $locked->stock_reserved_until = null;
            }

            $note = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null;
            $locked->transitionTo($to, $actor, $note);

            return $locked;
        });

        $order->setRawAttributes($locked->getAttributes(), true);
        $order->unsetRelation('histories');

        // Di luar transaksi: email gagal tidak boleh membatalkan perubahan status.
        $this->notifier->statusChanged($order);

        return $order;
    }

    private function restock(Order $order): void
    {
        $quantities = OrderItem::query()
            ->where('order_id', $order->id)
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
    }
}
