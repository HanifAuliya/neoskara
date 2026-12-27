<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\PublicImage;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalan untuk mengubah draf halaman. Baris dikunci selama perubahan supaya dua tab editor
 * tidak saling menimpa, hasilnya selalu dirapikan lewat BlockSchema, dan foto unggahan yang tidak lagi
 * dipakai draf maupun versi terbit dihapus dari disk.
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
final class ChangeDraft
{
    /**
     * @param  Closure(list<Block>): list<array<array-key, mixed>>  $change
     */
    public function handle(Page $page, Closure $change): Page
    {
        $before = [];

        DB::transaction(function () use ($page, $change, &$before): void {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $before = self::photoPaths($locked->draft);

            $locked->draft = BlockSchema::normalizeList($change($locked->draftBlocks()));
            $locked->save();

            $page->setRawAttributes($locked->getAttributes(), true);
        });

        self::deleteUnused($page, $before);

        return $page;
    }

    /**
     * Hapus foto unggahan dari daftar `$paths` yang tidak lagi dipakai draf atau versi terbit halaman.
     *
     * @param  list<string>  $paths
     */
    public static function deleteUnused(Page $page, array $paths): void
    {
        $used = [...self::photoPaths($page->draft), ...self::photoPaths($page->published ?? [])];

        foreach (array_diff(array_unique($paths), $used) as $path) {
            PublicImage::delete($path);
        }
    }

    /**
     * Semua `src` foto di dalam data blok (di level mana pun).
     *
     * @param  array<array-key, mixed>  $data
     * @return list<string>
     */
    public static function photoPaths(array $data): array
    {
        $paths = [];

        array_walk_recursive($data, function (mixed $value, int|string $key) use (&$paths): void {
            if ($key === 'src' && is_string($value) && $value !== '') {
                $paths[] = $value;
            }
        });

        return $paths;
    }

    /**
     * Posisi blok di draf, atau null.
     *
     * @param  list<Block>  $blocks
     */
    public static function indexOf(array $blocks, string $id): ?int
    {
        foreach ($blocks as $index => $block) {
            if ($block['id'] === $id) {
                return $index;
            }
        }

        return null;
    }
}
