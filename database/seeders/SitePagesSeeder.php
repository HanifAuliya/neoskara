<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PageKind;
use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\HomeContent;
use Illuminate\Database\Seeder;

/**
 * Halaman tambahan awal (Catalog, About Us, Community, Archive). Halaman yang sudah ada tidak diubah,
 * supaya isi yang sudah diedit di CMS tidak tertimpa saat seeder dijalankan ulang.
 * Menu header hanya ditambah tautan Catalog kalau belum ada; item menu lain tidak disentuh.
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

        $this->addHeaderLink('Catalog', '/halaman/catalog', after: '/shop');
    }

    private function addHeaderLink(string $label, string $href, string $after): void
    {
        $header = Page::query()->where('slug', Page::HEADER_SLUG)->first();
        if ($header === null) {
            return;
        }

        foreach (['draft', 'published'] as $column) {
            /** @var list<array<string, mixed>>|null $blocks */
            $blocks = $header->{$column};
            if (! is_array($blocks)) {
                continue;
            }

            foreach ($blocks as $index => $block) {
                if (($block['type'] ?? null) !== 'navbar' || ! is_array($block['content']['items'] ?? null)) {
                    continue;
                }
                /** @var list<array<string, mixed>> $items */
                $items = $block['content']['items'];
                if (in_array($href, array_column($items, 'href'), true)) {
                    continue;
                }

                $position = array_search($after, array_column($items, 'href'), true);
                $position = $position === false ? count($items) : $position + 1;
                array_splice($items, $position, 0, [['id' => BlockSchema::newId(), 'label' => $label, 'href' => $href, 'visible' => true, 'children' => []]]);
                $blocks[$index]['content']['items'] = $items;
            }

            $header->{$column} = $blocks;
        }

        $header->save();
    }
}
