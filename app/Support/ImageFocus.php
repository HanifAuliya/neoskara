<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Titik fokus foto (CSS object-position) yang diatur dari CMS,
 * mirip menggeser posisi gambar di Google Sites.
 *
 * Nilai dari CMS dibatasi ke format "X% Y%" supaya tidak bisa menyisipkan CSS lain.
 */
final class ImageFocus
{
    public const string DEFAULT = '50% 50%';

    public const string PATTERN = '/^(\d{1,3})% (\d{1,3})%$/';

    public static function toCss(?string $focus): string
    {
        [$x, $y] = self::toPoint($focus);

        return "{$x}% {$y}%";
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function toPoint(?string $focus): array
    {
        if ($focus === null || preg_match(self::PATTERN, trim($focus), $matches) !== 1) {
            return [50, 50];
        }

        return [min(100, (int) $matches[1]), min(100, (int) $matches[2])];
    }

    public static function fromPoint(int|float $x, int|float $y): string
    {
        $x = (int) round(max(0, min(100, $x)));
        $y = (int) round(max(0, min(100, $y)));

        return "{$x}% {$y}%";
    }
}
