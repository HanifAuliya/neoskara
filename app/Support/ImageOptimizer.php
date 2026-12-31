<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Foto unggahan admin sering berukuran beberapa MB langsung dari HP/kamera, padahal di halaman
 * tampil paling lebar ~1600px. Kelas ini memperkecil foto saat diunggah dan membuat versi kecil
 * (lebar SMALL_WIDTH) untuk HP dan kartu produk, supaya situs tetap ringan walau foto terus ditambah.
 *
 * Butuh ekstensi GD. Kalau GD tidak ada atau foto gagal dibaca, berkas asli disimpan apa adanya:
 * unggahan tidak boleh gagal hanya karena optimasi.
 */
final class ImageOptimizer
{
    public const int MAX_WIDTH = 1600;

    public const int SMALL_WIDTH = 640;

    private const int QUALITY = 80;

    /**
     * @param  'webp'|'jpg'  $format  jpg untuk foto yang dikirim lewat email (WebP belum didukung semua aplikasi email).
     * @return string path di disk public
     */
    public static function store(UploadedFile $file, string $directory, string $format = 'webp'): string
    {
        $optimized = self::encode((string) $file->getRealPath(), $format);

        if ($optimized === null) {
            $path = $file->store($directory, PublicImage::DISK);
            if ($path === false) {
                throw new RuntimeException('Gagal menyimpan foto.');
            }

            return $path;
        }

        [$full, $small, $extension] = $optimized;
        $path = trim($directory, '/').'/'.Str::random(40).'.'.$extension;
        $disk = Storage::disk(PublicImage::DISK);

        if (! $disk->put($path, $full)) {
            throw new RuntimeException('Gagal menyimpan foto.');
        }
        if ($small !== null) {
            $disk->put(self::smallPath($path), $small);
        }

        return $path;
    }

    /** Path versi kecil: `foto.webp` → `foto-640.webp`. */
    public static function smallPath(string $path): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return substr($path, 0, -strlen($extension) - 1).'-'.self::SMALL_WIDTH.'.'.$extension;
    }

    /**
     * Perkecil berkas yang sudah ada di tempatnya (format tetap) dan buat versi kecilnya.
     * Dipakai perintah `images:optimize` untuk foto lama dan aset bawaan.
     *
     * @return bool true kalau ada berkas yang ditulis
     */
    public static function optimizeInPlace(string $absolutePath): bool
    {
        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $format = match ($extension) {
            'jpg', 'jpeg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            default => null,
        };
        if ($format === null || ! self::available()) {
            return false;
        }

        $image = self::read($absolutePath);
        if ($image === null) {
            return false;
        }

        $changed = false;
        if (imagesx($image) > self::MAX_WIDTH) {
            $resized = self::resize($image, self::MAX_WIDTH);
            $data = self::output($resized, $format);
            if ($data !== null && file_put_contents($absolutePath, $data) !== false) {
                $image = $resized;
                $changed = true;
            }
        }

        $smallPath = self::smallPath($absolutePath);
        if (imagesx($image) > self::SMALL_WIDTH && ! is_file($smallPath)) {
            $data = self::output(self::resize($image, self::SMALL_WIDTH), $format);
            if ($data !== null && file_put_contents($smallPath, $data) !== false) {
                $changed = true;
            }
        }

        return $changed;
    }

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /**
     * @return array{0: string, 1: string|null, 2: string}|null isi foto besar, isi foto kecil, ekstensi
     */
    private static function encode(string $source, string $format): ?array
    {
        if (! self::available() || ($format === 'webp' && ! function_exists('imagewebp'))) {
            $format = 'jpg';
        }
        if (! self::available()) {
            return null;
        }

        $image = self::read($source);
        if ($image === null) {
            return null;
        }

        // JPEG tidak punya transparansi: logo PNG transparan tetap disimpan sebagai WebP, atau PNG kalau WebP tidak tersedia.
        if ($format === 'jpg' && self::hasAlpha($image)) {
            $format = function_exists('imagewebp') ? 'webp' : 'png';
        }

        $full = imagesx($image) > self::MAX_WIDTH ? self::resize($image, self::MAX_WIDTH) : $image;
        $fullData = self::output($full, $format);
        if ($fullData === null) {
            return null;
        }

        $smallData = imagesx($full) > self::SMALL_WIDTH ? self::output(self::resize($full, self::SMALL_WIDTH), $format) : null;

        return [$fullData, $smallData, $format];
    }

    private static function read(string $path): ?GdImage
    {
        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            return null;
        }

        $image = @imagecreatefromstring($contents);
        if (! $image instanceof GdImage) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return self::orient($image, $path);
    }

    /** Foto HP menyimpan arah putar di EXIF; tanpa ini foto potret bisa tampil miring. */
    private static function orient(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private static function resize(GdImage $image, int $width): GdImage
    {
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $resized = imagecreatetruecolor($width, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $resized;
    }

    private static function hasAlpha(GdImage $image): bool
    {
        // Cek sampel piksel saja; foto besar tidak perlu diperiksa satu per satu.
        $step = max(1, (int) (min(imagesx($image), imagesy($image)) / 40));
        for ($x = 0; $x < imagesx($image); $x += $step) {
            for ($y = 0; $y < imagesy($image); $y += $step) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function output(GdImage $image, string $format): ?string
    {
        ob_start();
        $ok = match ($format) {
            'webp' => imagewebp($image, null, self::QUALITY),
            'png' => imagepng($image, null, 8),
            default => imagejpeg(self::flatten($image), null, self::QUALITY),
        };
        $data = ob_get_clean();

        return $ok && is_string($data) && $data !== '' ? $data : null;
    }

    /** JPEG tanpa alfa: piksel transparan dijadikan putih, bukan hitam. */
    private static function flatten(GdImage $image): GdImage
    {
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        $white = (int) imagecolorallocate($flat, 255, 255, 255);
        imagefill($flat, 0, 0, $white);
        imagealphablending($flat, true);
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageinterlace($flat, true);

        return $flat;
    }
}
