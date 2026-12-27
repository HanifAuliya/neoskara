<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * draft → scheduled → sending → sent, atau draft → sending langsung.
 * Jadwal bisa dibatalkan (scheduled → draft). Kampanye yang sudah mulai terkirim tidak bisa mundur.
 */
enum CampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Sent = 'sent';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft => [self::Scheduled, self::Sending],
            self::Scheduled => [self::Draft, self::Sending],
            self::Sending => [self::Sent],
            self::Sent => [],
        }, true);
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function label(): string
    {
        return __('admin.campaigns.status.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'outline',
            self::Scheduled, self::Sending => 'dark',
            self::Sent => 'accent',
        };
    }
}
