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

    /** Hapus berkas unggahan; aset bawaan di public/ tidak pernah disentuh. */
    public static function delete(?string $path): void
    {
        if ($path !== null && self::isUpload($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
