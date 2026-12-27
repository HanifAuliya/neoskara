<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Models\HomeBlock;
use App\Support\HomeBlockSchema;
use App\Support\PublicImage;

final class SaveHomeBlock
{
    /**
     * Isi dirapikan lewat skema sebelum disimpan. Foto unggahan yang tidak lagi dipakai blok ini ikut dihapus.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $content
     */
    public function handle(HomeBlock $block, ?string $anchor, array $settings, array $content): HomeBlock
    {
        $before = self::photoPaths($block->content);

        $block->anchor = $anchor;
        $block->settings = HomeBlockSchema::normalizeSettings($block->type, $settings);
        $block->content = HomeBlockSchema::normalize($block->type, $content);
        $block->save();

        foreach (array_diff($before, self::photoPaths($block->content)) as $path) {
            PublicImage::delete($path);
        }

        return $block;
    }

    /**
     * Semua `src` foto di dalam isi blok (foto tunggal, daftar foto, di level mana pun).
     *
     * @param  array<array-key, mixed>  $content
     * @return list<string>
     */
    public static function photoPaths(array $content): array
    {
        $paths = [];

        array_walk_recursive($content, function (mixed $value, int|string $key) use (&$paths): void {
            if ($key === 'src' && is_string($value) && $value !== '') {
                $paths[] = $value;
            }
        });

        return $paths;
    }
}
