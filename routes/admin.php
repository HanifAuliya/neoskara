<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\Admin\PreviewController;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Livewire\Admin\Collections\Form as CollectionForm;
use App\Livewire\Admin\Collections\Index as CollectionIndex;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Pages\Editor as PageEditor;
use App\Livewire\Admin\Pages\Index as PageIndex;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Products\Index as ProductIndex;
use App\Livewire\Admin\Site\ThemeEditor;
use Illuminate\Support\Facades\Route;

/*
 * CMS admin. Semua halaman (kecuali login) butuh login + gate `access-admin`.
 * Livewire menerapkan ulang middleware `auth` dan `can` pada setiap request update komponen,
 * dan setiap aksi juga dicek lewat Policy di komponennya.
 */
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::livewire('/login', Login::class)->middleware('guest')->name('login');
    Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
        Route::livewire('/', Dashboard::class)->name('dashboard');

        Route::livewire('/produk', ProductIndex::class)->name('products.index');
        Route::livewire('/produk/baru', ProductForm::class)->name('products.create');
        Route::livewire('/produk/{product:id}', ProductForm::class)->whereNumber('product')->name('products.edit');

        // Editor visual: beranda, halaman tambahan, header, footer. Pratinjau draf dimuat di iframe editor.
        Route::livewire('/beranda', PageEditor::class)->name('home.edit');
        Route::livewire('/halaman', PageIndex::class)->name('pages.index');
        Route::livewire('/halaman/{page:id}/editor', PageEditor::class)->whereNumber('page')->name('pages.edit');
        Route::livewire('/tampilan/header', PageEditor::class)->name('site.header');
        Route::livewire('/tampilan/footer', PageEditor::class)->name('site.footer');
        Route::livewire('/tampilan/tema', ThemeEditor::class)->name('site.theme');
        Route::get('/pratinjau/{page:id}', PreviewController::class)->whereNumber('page')->name('preview');

        Route::livewire('/kategori', CategoryIndex::class)->name('categories.index');

        Route::livewire('/koleksi', CollectionIndex::class)->name('collections.index');
        Route::livewire('/koleksi/baru', CollectionForm::class)->name('collections.create');
        Route::livewire('/koleksi/{collection:id}', CollectionForm::class)->whereNumber('collection')->name('collections.edit');
    });
});
