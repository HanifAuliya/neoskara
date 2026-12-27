<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Enums\PageKind;
use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\HomeContent;

final class CreatePage
{
    /** Halaman baru dimulai dengan satu "Bagian bebas" dan belum terbit. */
    public function handle(string $title, string $slug, ?string $metaDescription): Page
    {
        $section = HomeContent::template('section');

        return Page::query()->create([
            'kind' => PageKind::Page,
            'slug' => $slug,
            'title' => $title,
            'meta_description' => $metaDescription,
            'draft' => BlockSchema::normalizeList($section === null ? [] : [[...$section, 'visible' => true]]),
            'published' => null,
        ]);
    }
}
