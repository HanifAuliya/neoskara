<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Site\PrepareBlocks;
use App\Enums\PageKind;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Halaman tambahan buatan admin (/halaman/{slug}); hanya versi terbit yang tampil. */
class PageShow extends Component
{
    public Page $page;

    public function mount(string $slug): void
    {
        $page = Page::query()
            ->where('kind', PageKind::Page->value)
            ->where('slug', $slug)
            ->whereNotNull('published')
            ->first();

        abort_if($page === null || $page->isHome(), 404);

        $this->page = $page;
    }

    public function render(PrepareBlocks $prepareBlocks): View
    {
        return view('livewire.pages.home', $prepareBlocks->handle($this->page->publishedBlocks()))
            ->title($this->page->title)
            ->layoutData(['description' => $this->page->meta_description ?: null]);
    }
}
