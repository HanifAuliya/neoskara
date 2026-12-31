<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\InvalidOrderTransition;
use App\Services\OrderStatusService;
use LogicException;

/**
 * Menutup pesanan yang belum dibayar (batal atau kedaluwarsa) dan mengembalikan stok yang
 * direservasi, lewat OrderStatusService (pesanan dikunci dan statusnya dibaca ulang, jadi dua
 * pemanggil bersamaan tidak mengembalikan stok dua kali).
 */
final readonly class ReleaseOrderStock
{
    public function __construct(private OrderStatusService $statuses) {}

    /** @return bool false kalau pesanan sudah tidak menunggu pembayaran (tidak ada yang diubah) */
    public function handle(Order $order, OrderStatus $to, string $actor, ?string $reason = null): bool
    {
        if (! in_array($to, [OrderStatus::Cancelled, OrderStatus::Expired], true)) {
            throw new LogicException('Stok hanya dikembalikan untuk pesanan batal atau kedaluwarsa.');
        }

        try {
            $this->statuses->transition($order, $to, $actor, $reason);
        } catch (InvalidOrderTransition) {
            return false;
        }

        return true;
    }
}
