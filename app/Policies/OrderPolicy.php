<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** Pembeli hanya melihat pesanannya sendiri. Admin melihat pesanan lewat detail pelanggan (Tahap 7: halaman pesanan). */
final class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id !== null && $user->id === $order->user_id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $order->status->holdsReservation();
    }
}
