<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Catalog\GetLatestProducts;
use App\Models\Category;
use App\Support\HomeContent;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(GetLatestProducts $latestProducts): View
    {
        return view('livewire.pages.home', [
            'blocks' => HomeContent::blocks(),
            'categories' => Category::query()->topLevel()->ordered()->get(),
            'products' => $latestProducts->handle(),
        ])->title(__('store.home.title'));
    }
}
