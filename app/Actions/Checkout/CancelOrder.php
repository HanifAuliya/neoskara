<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use LogicException;

/** Pembeli membatalkan pesanannya sendiri selama belum dibayar. Stok langsung kembali. */
final readonly class CancelOrder
{
    public function __construct(private ReleaseOrderStock $release) {}

    /** @throws ValidationException */
    public function handle(User $user, Order $order): void
    {
        if ($order->user_id !== $user->id) {
            throw new LogicException('Pesanan milik akun lain.');
        }

        if (! $this->release->handle($order, OrderStatus::Cancelled, 'customer:'.$user->id, 'Dibatalkan pembeli')) {
            throw ValidationException::withMessages(['order' => __('store.order.cannot_cancel')]);
        }
    }
}
