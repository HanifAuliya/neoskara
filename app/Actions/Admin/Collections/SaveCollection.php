<?php

declare(strict_types=1);

namespace App\Actions\Admin\Collections;

use App\Models\Collection;
use App\Support\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SaveCollection
{
    /**
     * Banner baru menggantikan banner lama; berkas lama dihapus setelah data tersimpan.
     *
     * @param  array{name: string, slug: string, description: string|null, banner_alt: string|null, banner_focus: string, is_featured: bool, released_at: Carbon|null}  $data
     */
    public function handle(?Collection $collection, array $data, ?UploadedFile $banner = null, bool $removeBanner = false): Collection
    {
        $collection ??= new Collection;
        $oldBanner = $collection->banner_path;
        $newBanner = null;

        if ($banner !== null) {
            $newBanner = ImageOptimizer::store($banner, PublicImage::UPLOAD_PREFIX.'collections');
        }

        try {
            DB::transaction(function () use ($collection, $data, $newBanner, $removeBanner): void {
                $collection->fill($data);
                if ($newBanner !== null) {
                    $collection->banner_path = $newBanner;
                } elseif ($removeBanner) {
                    $collection->banner_path = null;
                }
                $collection->save();
            });
        } catch (\Throwable $e) {
            PublicImage::delete($newBanner);

            throw $e;
        }

        if ($oldBanner !== null && $oldBanner !== $collection->banner_path) {
            PublicImage::delete($oldBanner);
        }

        return $collection;
    }
}
