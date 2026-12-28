<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan toko yang bisa diatur admin (CMS > Tema & teks > Toko). Kunci yang tidak diisi
 * memakai nilai bawaan dari config/cart.php.
 */
final class StoreSettings
{
    /**
     * @return array{max_per_item?: int}
     */
    public static function normalize(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $normalized = [];

        $max = $value['max_per_item'] ?? null;
        if (is_int($max) || (is_string($max) && ctype_digit(trim($max)))) {
            $max = (int) $max;
            if ($max >= 1 && $max <= self::maxPerItemLimit()) {
                $normalized['max_per_item'] = $max;
            }
        }

        return $normalized;
    }

    public static function maxPerItemLimit(): int
    {
        return max(1, (int) config('cart.max_per_item_limit'));
    }
}
