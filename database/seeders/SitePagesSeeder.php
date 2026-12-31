<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PageKind;
use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\HomeContent;
use Illuminate\Database\Seeder;

/**
 * Halaman tambahan awal (About Us, Community, Archive). Halaman yang sudah ada tidak diubah,
 * supaya isi yang sudah diedit di CMS tidak tertimpa saat seeder dijalankan ulang.
 */
class SitePagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (HomeContent::defaultPages() as $definition) {
            if (Page::query()->where('slug', $definition['slug'])->exists()) {
                continue;
            }

            $blocks = BlockSchema::normalizeList($definition['blocks']);

            Page::query()->create([
                'kind' => PageKind::Page,
                'slug' => $definition['slug'],
                'title' => $definition['title'],
                'meta_description' => $definition['meta_description'],
                'draft' => $blocks,
                'published' => $blocks,
                'published_at' => now(),
            ]);
        }
    }
}
