<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class StorePageImage
{
    /** File sudah divalidasi (tipe & ukuran) di komponen editor. */
    public function handle(UploadedFile $file): string
    {
        $path = $file->store(PublicImage::UPLOAD_PREFIX.'pages', PublicImage::DISK);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan foto.');
        }

        return $path;
    }
}
