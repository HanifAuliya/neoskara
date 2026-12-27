<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Site\PrepareBlocks;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(PrepareBlocks $prepareBlocks): View
    {
        $page = Page::home();

        return view('livewire.pages.home', $prepareBlocks->handle($page->publishedBlocks()))
            ->title($page->title === 'Beranda' ? __('store.home.title') : $page->title);
    }
}
