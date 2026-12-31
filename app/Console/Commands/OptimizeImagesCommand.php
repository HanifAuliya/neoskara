<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;

/**
 * Untuk foto yang sudah ada sebelum unggahan dioptimasi otomatis: perkecil yang terlalu lebar dan
 * buat versi kecil (-640). Aman dijalankan ulang; berkas yang sudah punya versi kecil dilewati.
 */
#[Signature('neoskara:optimize-images')]
#[Description('Perkecil foto unggahan & bawaan dan buat versi kecil untuk HP')]
final class OptimizeImagesCommand extends Command
{
    public function handle(): int
    {
        if (! ImageOptimizer::available()) {
            $this->error('Ekstensi GD tidak tersedia, foto tidak bisa dioptimasi.');

            return self::FAILURE;
        }

        $roots = array_filter([
            public_path('images'),
            Storage::disk(PublicImage::DISK)->path(rtrim(PublicImage::UPLOAD_PREFIX, '/')),
        ], is_dir(...));

        $changed = 0;
        $finder = Finder::create()->files()->in($roots)->name(['*.jpg', '*.jpeg', '*.png', '*.webp'])
            ->notName('*-'.ImageOptimizer::SMALL_WIDTH.'.*');

        foreach ($finder as $file) {
            if (ImageOptimizer::optimizeInPlace($file->getRealPath())) {
                $changed++;
            }
        }

        $this->info("{$changed} foto dioptimasi.");

        return self::SUCCESS;
    }
}
