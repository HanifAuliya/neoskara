<?php

declare(strict_types=1);

namespace App\Enums;

enum SubscriberStatus: string
{
    /** Sudah mengisi form, belum klik tautan konfirmasi (double opt-in). */
    case Pending = 'pending';
    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return __('admin.subscribers.status.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Subscribed => 'accent',
            self::Pending => 'outline',
            self::Unsubscribed => 'dark',
        };
    }

    /** Hanya pelanggan berstatus ini yang boleh menerima email promo. */
    public function receivesMarketing(): bool
    {
        return $this === self::Subscribed;
    }
}
