<?php

declare(strict_types=1);

namespace App\Support\Orders;

/** Nama kurir dan tautan lacak untuk resi yang diisi admin. */
final class TrackingLink
{
    /** @return array<string, string> kode => nama */
    public static function couriers(): array
    {
        /** @var array<string, string> $couriers */
        $couriers = (array) config('shipping.tracking_couriers', []);

        return $couriers;
    }

    public static function courierName(?string $code): string
    {
        if ($code === null || $code === '') {
            return '';
        }

        return self::couriers()[$code] ?? strtoupper($code);
    }

    public static function url(?string $courier, ?string $number): ?string
    {
        if ($number === null || $number === '') {
            return null;
        }

        /** @var array<string, string> $perCourier */
        $perCourier = (array) config('shipping.tracking_urls', []);
        $template = $perCourier[(string) $courier] ?? (string) config('shipping.tracking_url', '');
        if ($template === '') {
            return null;
        }

        return strtr($template, ['{number}' => rawurlencode($number), '{courier}' => rawurlencode((string) $courier)]);
    }
}
