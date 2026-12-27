<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Site\PrepareBlocks;
use App\Enums\PageKind;
use App\Models\Page;
use App\Support\SitePreview;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Pratinjau draf untuk iframe editor CMS. Header, footer, dan tema juga dibaca dari draf.
 * Untuk header/footer, isi halaman yang ditampilkan adalah draf beranda.
 */
final class PreviewController
{
    public function __invoke(Page $page, SitePreview $preview, PrepareBlocks $prepareBlocks): View
    {
        Gate::authorize('update', $page);

        $preview->enable();
        $content = $page->kind === PageKind::Page ? $page : Page::home();
        $prepared = $prepareBlocks->handle($content->draftBlocks(), true);

        $html = view('blocks.list', [...$prepared, 'region' => $page->kind === PageKind::Page ? 'page' : 'content'])->render();

        return view('layouts.app', [
            'slot' => new HtmlString($html),
            'title' => __('admin.preview.title', ['page' => $content->title]),
        ]);
    }
}
