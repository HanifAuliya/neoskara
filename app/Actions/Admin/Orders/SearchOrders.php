<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class SearchOrders
{
    /** @return LengthAwarePaginator<int, Order> */
    public function handle(string $search, ?OrderStatus $status, int $perPage = 25): LengthAwarePaginator
    {
        $search = trim($search);

        return Order::query()
            ->with('user:id,name')
            ->withCount('items')
            ->when($status !== null, fn ($query) => $query->where('status', $status?->value))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                // Nama dicari di akun dan di snapshot penerima, supaya pesanan akun yang sudah dihapus tetap ketemu.
                $query->where(fn ($q) => $q->where('number', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('shipping_address->recipient_name', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)));
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
