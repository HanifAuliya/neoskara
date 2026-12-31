<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\OrderEmail;
use App\Models\SiteSetting;

/**
 * Email status mana yang aktif. Disimpan di `site_settings` kunci `order_emails` (langsung
 * berlaku, tanpa draf). Bawaan: semua aktif.
 */
final class OrderEmailSettings
{
    public const string KEY = 'order_emails';

    /** @return array<string, bool> */
    public function all(): array
    {
        $stored = SiteSetting::query()->where('key', self::KEY)->value('published');
        $stored = is_string($stored) ? json_decode($stored, true) : $stored;
        $stored = is_array($stored) ? $stored : [];

        $settings = [];
        foreach (OrderEmail::cases() as $email) {
            $settings[$email->value] = (bool) ($stored[$email->value] ?? true);
        }

        return $settings;
    }

    public function enabled(OrderEmail $email): bool
    {
        return $this->all()[$email->value];
    }

    /** @param  array<string, bool>  $settings */
    public function save(array $settings): void
    {
        $clean = [];
        foreach (OrderEmail::cases() as $email) {
            $clean[$email->value] = (bool) ($settings[$email->value] ?? false);
        }

        $setting = SiteSetting::for(self::KEY);
        $setting->draft = $clean;
        $setting->published = $clean;
        $setting->published_at = now();
        $setting->save();
    }
}
