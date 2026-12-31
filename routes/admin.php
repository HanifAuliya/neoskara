<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\Admin\PreviewController;
use App\Http\Controllers\Admin\SubscriberExportController;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Livewire\Admin\Analytics\Index as AnalyticsIndex;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Auth\TwoFactorChallenge;
use App\Livewire\Admin\Campaigns\Form as CampaignForm;
use App\Livewire\Admin\Campaigns\Index as CampaignIndex;
use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Livewire\Admin\Collections\Form as CollectionForm;
use App\Livewire\Admin\Collections\Index as CollectionIndex;
use App\Livewire\Admin\Customers\Index as CustomerIndex;
use App\Livewire\Admin\Customers\Show as CustomerShow;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Orders\Index as OrderIndex;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Livewire\Admin\Pages\Editor as PageEditor;
use App\Livewire\Admin\Pages\Index as PageIndex;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Products\Index as ProductIndex;
use App\Livewire\Admin\Security\TwoFactor as SecurityTwoFactor;
use App\Livewire\Admin\Site\ThemeEditor;
use App\Livewire\Admin\Subscribers\Index as SubscriberIndex;
use Illuminate\Support\Facades\Route;

/*
 * CMS admin. Semua halaman (kecuali login) butuh login + gate `access-admin` + 2FA (PLAN.md bagian 22).
 * Livewire menerapkan ulang middleware `auth` dan `can` pada setiap request update komponen,
 * dan setiap aksi juga dicek lewat Policy di komponennya.
 */
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::livewire('/login', Login::class)->middleware('guest')->name('login');
    // Langkah kedua login: belum login, sesi hanya membawa tanda "password benar, menunggu kode".
    Route::livewire('/login/kode', TwoFactorChallenge::class)->middleware('guest')->name('two-factor.challenge');
    Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

    // Pasang / kelola authenticator. Satu-satunya halaman yang boleh dibuka admin yang belum memasang 2FA.
    Route::livewire('/keamanan', SecurityTwoFactor::class)
        ->middleware(['auth', 'can:access-admin', EnsureAdminTwoFactor::class.':setup'])
        ->name('security');

    Route::middleware(['auth', 'can:access-admin', EnsureAdminTwoFactor::class])->group(function (): void {
        Route::livewire('/', Dashboard::class)->name('dashboard');
        Route::livewire('/analisis', AnalyticsIndex::class)->name('analytics');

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

        // Pesanan: daftar, detail, ubah status (OrderStatusService), resi, email ke pembeli.
        Route::livewire('/pesanan', OrderIndex::class)->name('orders.index');
        Route::livewire('/pesanan/{order}', OrderShow::class)->name('orders.show');

        // Pelanggan & email promo.
        Route::livewire('/pelanggan', CustomerIndex::class)->name('customers.index');
        Route::livewire('/pelanggan/{customer:id}', CustomerShow::class)->whereNumber('customer')->name('customers.show');
        Route::livewire('/daftar-email', SubscriberIndex::class)->name('subscribers.index');
        Route::get('/daftar-email/ekspor', SubscriberExportController::class)->name('subscribers.export');
        Route::livewire('/kampanye', CampaignIndex::class)->name('campaigns.index');
        Route::livewire('/kampanye/baru', CampaignForm::class)->name('campaigns.create');
        Route::livewire('/kampanye/{campaign:id}', CampaignForm::class)->whereNumber('campaign')->name('campaigns.edit');
    });
});
