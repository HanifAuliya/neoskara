<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;

final class UpdatePageDetails
{
    /** Judul & meta langsung berlaku (bukan bagian draf). Slug beranda/header/footer tidak bisa diubah. */
    public function handle(Page $page, string $title, string $slug, ?string $metaDescription): Page
    {
        $page->title = $title;
        $page->meta_description = $metaDescription;
        if (! $page->isSpecial()) {
            $page->slug = $slug;
        }
        $page->save();

        return $page;
    }
}
