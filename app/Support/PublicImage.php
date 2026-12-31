<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Foto bisa berasal dari dua tempat:
 * - unggahan admin di disk `public` (path diawali `uploads/`),
 * - aset bawaan di folder public/ (data seeder, mis. `images/products/...`).
 */
final class PublicImage
{
    public const string DISK = 'public';

    public const string UPLOAD_PREFIX = 'uploads/';

    /** @var array<string, string|null> */
    private static array $srcsets = [];

    public static function url(string $path): string
    {
        return self::isUpload($path)
            ? Storage::disk(self::DISK)->url($path)
            : asset($path);
    }

    public static function isUpload(string $path): bool
    {
        return str_starts_with($path, self::UPLOAD_PREFIX);
    }

    /** Hapus berkas unggahan (beserta versi kecilnya); aset bawaan di public/ tidak pernah disentuh. */
    public static function delete(?string $path): void
    {
        if ($path !== null && self::isUpload($path)) {
            Storage::disk(self::DISK)->delete([$path, ImageOptimizer::smallPath($path)]);
        }
    }

    /**
     * Nilai `srcset` kalau versi kecil foto ada (dibuat ImageOptimizer), supaya HP tidak mengunduh foto penuh.
     * Hasil dicek sekali per foto per request.
     */
    public static function srcset(string $path): ?string
    {
        if (array_key_exists($path, self::$srcsets)) {
            return self::$srcsets[$path];
        }

        $full = self::absolutePath($path);
        $small = self::absolutePath(ImageOptimizer::smallPath($path));
        $size = $full !== null && $small !== null && is_file($small) ? @getimagesize($full) : false;

        return self::$srcsets[$path] = is_array($size)
            ? self::url(ImageOptimizer::smallPath($path)).' '.ImageOptimizer::SMALL_WIDTH.'w, '.self::url($path).' '.$size[0].'w'
            : null;
    }

    private static function absolutePath(string $path): ?string
    {
        if (str_contains($path, '..')) {
            return null;
        }

        return self::isUpload($path) ? Storage::disk(self::DISK)->path($path) : public_path($path);
    }
}
