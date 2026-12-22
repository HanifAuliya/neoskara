<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Titik fokus foto (CSS object-position) yang nanti diatur dari CMS,
 * mirip menggeser posisi gambar di Google Sites.
 *
 * Nilai dari CMS dibatasi ke format "X% Y%" supaya tidak bisa menyisipkan CSS lain.
 */
final class ImageFocus
{
    public const string DEFAULT = '50% 50%';

    public static function toCss(?string $focus): string
    {
        if ($focus === null || preg_match('/^(\d{1,3})% (\d{1,3})%$/', trim($focus), $matches) !== 1) {
            return self::DEFAULT;
        }

        $x = min(100, (int) $matches[1]);
        $y = min(100, (int) $matches[2]);

        return "{$x}% {$y}%";
    }
}
