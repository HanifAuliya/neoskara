<?php

declare(strict_types=1);

namespace App\Enums;

/** Email status pesanan ke pembeli. Masing-masing bisa dimatikan dari CMS > Pesanan. */
enum OrderEmail: string
{
    case Created = 'created';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Status yang tidak punya email (dikemas, dana dikembalikan) = null. */
    public static function forStatus(OrderStatus $status): ?self
    {
        return match ($status) {
            OrderStatus::PendingPayment => self::Created,
            OrderStatus::Paid => self::Paid,
            OrderStatus::Shipped => self::Shipped,
            OrderStatus::Completed => self::Completed,
            OrderStatus::Cancelled, OrderStatus::Expired => self::Cancelled,
            OrderStatus::Processing, OrderStatus::Refunded => null,
        };
    }

    public function label(): string
    {
        return __('admin.orders.emails.'.$this->value);
    }
}
