<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Support\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;

final class StorePageImage
{
    /** File sudah divalidasi (tipe & ukuran) di komponen editor. */
    public function handle(UploadedFile $file): string
    {
        return ImageOptimizer::store($file, PublicImage::UPLOAD_PREFIX.'pages');
    }
}
