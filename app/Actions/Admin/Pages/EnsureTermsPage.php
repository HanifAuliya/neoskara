<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Enums\PageKind;
use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\HomeContent;

/**
 * Halaman "Ketentuan Layanan" yang ditautkan dari halaman masuk. Dibuat sekali sebagai kerangka
 * terbit; isinya diganti admin lewat CMS sebelum toko dibuka. Halaman yang sudah ada tidak diubah.
 */
final class EnsureTermsPage
{
    public const string SLUG = 'ketentuan-layanan';

    public function handle(): Page
    {
        $existing = Page::query()->where('slug', self::SLUG)->first();
        if ($existing !== null) {
            return $existing;
        }

        $section = HomeContent::template('section') ?? [];

        $heading = BlockSchema::newElement('heading');
        $heading['text'] = __('store.terms.heading');
        $heading['level'] = 'h2';

        $paragraph = BlockSchema::newElement('paragraph');
        $paragraph['html'] = '<p>'.e(__('store.terms.placeholder')).'</p>';

        $column = BlockSchema::newColumn();
        $column['elements'] = [$heading, $paragraph];

        $blocks = BlockSchema::normalizeList([[
            ...$section,
            'visible' => true,
            'content' => ['columns' => [$column]],
        ]]);

        return Page::query()->create([
            'kind' => PageKind::Page,
            'slug' => self::SLUG,
            'title' => __('store.terms.title'),
            'meta_description' => null,
            'draft' => $blocks,
            'published' => $blocks,
            'published_at' => now(),
        ]);
    }
}
