<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Models\Page;
use App\Support\SitePreview;

/**
 * Header dan footer untuk layout toko. Pengunjung melihat versi terbit; pratinjau CMS melihat draf.
 *
 * @phpstan-import-type BlockData from PrepareBlocks
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
final class GetSiteRegions
{
    public function __construct(
        private readonly PrepareBlocks $prepareBlocks,
        private readonly SitePreview $preview,
    ) {}

    /**
     * @return array{header: array{blocks: list<Block>, data: BlockData, editing: bool}, footer: array{blocks: list<Block>, data: BlockData, editing: bool}}
     */
    public function handle(): array
    {
        $editing = $this->preview->active();
        $pages = Page::query()->whereIn('slug', [Page::HEADER_SLUG, Page::FOOTER_SLUG])->get()->keyBy('slug');
        $header = $pages->get(Page::HEADER_SLUG) ?? Page::header();
        $footer = $pages->get(Page::FOOTER_SLUG) ?? Page::footer();

        return [
            'header' => $this->prepareBlocks->handle($editing ? $header->draftBlocks() : $header->publishedBlocks(), $editing),
            'footer' => $this->prepareBlocks->handle($editing ? $footer->draftBlocks() : $footer->publishedBlocks(), $editing),
        ];
    }
}
