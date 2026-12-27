<?php

declare(strict_types=1);

use App\Livewire\Pages\Home;
use App\Livewire\Pages\PageShow;
use App\Livewire\Pages\ProductShow;
use App\Livewire\Pages\Shop;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->name('home');

Route::livewire('/shop', Shop::class)->name('shop');
Route::livewire('/kategori/{category:slug}', Shop::class)->name('categories.show');
Route::livewire('/koleksi/{collection:slug}', Shop::class)->name('collections.show');
Route::livewire('/produk/{product}', ProductShow::class)->name('products.show');
Route::livewire('/halaman/{slug}', PageShow::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('pages.show');

require __DIR__.'/admin.php';
