<?php

declare(strict_types=1);

namespace App\Support\Checkout;

use Illuminate\Support\Carbon;

/**
 * Nomor pesanan, mis. `NSK-20261228-7KQ2M`: tanggal WITA + 5 karakter acak tanpa huruf yang
 * mirip angka (0/O, 1/I/L), supaya mudah dibacakan lewat WhatsApp. Acak, jadi jumlah pesanan
 * toko tidak bisa ditebak dari nomornya.
 */
final class OrderNumber
{
    private const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function generate(?Carbon $at = null): string
    {
        $date = ($at ?? now())->copy()->setTimezone('Asia/Makassar')->format('Ymd');
        $suffix = '';
        for ($i = 0; $i < 5; $i++) {
            $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return "NSK-{$date}-{$suffix}";
    }
}
