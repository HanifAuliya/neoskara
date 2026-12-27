<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\Product;
use App\Models\ProductImage;
use App\Support\ImageFocus;
use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

final class StoreProductImages
{
    /**
     * File sudah divalidasi (tipe & ukuran) di komponen sebelum sampai sini.
     *
     * @param  list<UploadedFile>  $files
     * @return list<ProductImage>
     */
    public function handle(Product $product, array $files, ?int $colorId): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $path = $file->store(PublicImage::UPLOAD_PREFIX.'products/'.$product->id, PublicImage::DISK);
                if ($path === false) {
                    throw new \RuntimeException('Gagal menyimpan foto.');
                }
                $stored[] = $path;
            }

            return DB::transaction(function () use ($product, $stored, $colorId): array {
                $nextOrder = (int) $product->images()->max('sort_order') + 1;
                $images = [];

                foreach ($stored as $index => $path) {
                    $images[] = $product->images()->create([
                        'color_id' => $colorId,
                        'path' => $path,
                        'alt' => $product->name,
                        'focus' => ImageFocus::DEFAULT,
                        'sort_order' => $nextOrder + $index,
                    ]);
                }

                return $images;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan berkas yatim kalau penyimpanan ke database gagal.
            foreach ($stored as $path) {
                PublicImage::delete($path);
            }

            throw $e;
        }
    }
}
