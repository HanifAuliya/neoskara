<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Support\DummyCatalog;
use App\Support\HomeContent;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(): View
    {
        return view('livewire.pages.home', [
            'blocks' => HomeContent::blocks(),
            'categories' => DummyCatalog::categories(),
            'products' => DummyCatalog::latestDrop(),
        ])->title(__('store.home.title'));
    }
}
