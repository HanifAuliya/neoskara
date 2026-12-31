<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * pending_payment → paid → processing → shipped → completed,
 * cabang expired/cancelled dari pending_payment dan refunded dari paid/processing.
 * Status hanya boleh maju; pesanan yang sudah dibayar tidak bisa kembali menunggu pembayaran.
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::PendingPayment => [self::Paid, self::Expired, self::Cancelled],
            self::Paid => [self::Processing, self::Refunded],
            self::Processing => [self::Shipped, self::Refunded],
            self::Shipped => [self::Completed],
            self::Completed, self::Expired, self::Cancelled, self::Refunded => [],
        }, true);
    }

    /**
     * Status berikutnya yang boleh dipilih admin. Kedaluwarsa hanya diberikan sistem (job batas waktu).
     *
     * @return list<self>
     */
    public function adminNextStatuses(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $next): bool => $next !== self::Expired && $this->canTransitionTo($next),
        ));
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Expired, self::Cancelled, self::Refunded], true);
    }

    /** Stok pesanan ini masih ditahan (belum terjual, belum dikembalikan). */
    public function holdsReservation(): bool
    {
        return $this === self::PendingPayment;
    }

    public function label(): string
    {
        return __('store.order.status.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PendingPayment => 'outline',
            self::Paid, self::Processing, self::Shipped => 'dark',
            self::Completed => 'accent',
            self::Expired, self::Cancelled, self::Refunded => 'light',
        };
    }
}
