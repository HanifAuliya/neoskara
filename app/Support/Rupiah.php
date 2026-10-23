<?php

declare(strict_types=1);

namespace App\Support;

final class Rupiah
{
    public static function format(int $amount): string
    {
        $formatted = number_format(abs($amount), 0, ',', '.');

        return ($amount < 0 ? '-' : '').'Rp'.$formatted;
    }
}
