<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class StoreHomeImage
{
    /** File sudah divalidasi (tipe & ukuran) di komponen editor. */
    public function handle(UploadedFile $file): string
    {
        $path = $file->store(PublicImage::UPLOAD_PREFIX.'home', PublicImage::DISK);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan foto.');
        }

        return $path;
    }
}
