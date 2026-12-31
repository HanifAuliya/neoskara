<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** Pembeli hanya melihat pesanannya sendiri; admin mengelola semua pesanan dari CMS > Pesanan. */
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

    /** CMS > Pesanan: lihat semua, ubah status, isi resi, atur email. */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
