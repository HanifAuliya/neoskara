<?php

declare(strict_types=1);

use App\Http\Controllers\Account\GoogleCallbackController;
use App\Http\Controllers\Account\GoogleRedirectController;
use App\Http\Controllers\Account\LogoutController;
use App\Http\Controllers\Account\VerifyEmailController;
use App\Http\Controllers\Newsletter\ConfirmSubscriptionController;
use App\Http\Controllers\Newsletter\OneClickUnsubscribeController;
use App\Http\Controllers\Seo\SitemapController;
use App\Livewire\Account\Addresses as AccountAddresses;
use App\Livewire\Account\Dashboard as AccountDashboard;
use App\Livewire\Account\ForgotPassword;
use App\Livewire\Account\Login;
use App\Livewire\Account\Orders as AccountOrders;
use App\Livewire\Account\OrderShow;
use App\Livewire\Account\Register;
use App\Livewire\Account\ResetPassword;
use App\Livewire\Account\SignIn;
use App\Livewire\Account\VerifyEmailNotice;
use App\Livewire\Checkout\CheckoutPage;
use App\Livewire\Newsletter\Confirm as NewsletterConfirm;
use App\Livewire\Newsletter\Unsubscribe;
use App\Livewire\Pages\CartPage;
use App\Livewire\Pages\Home;
use App\Livewire\Pages\PageShow;
use App\Livewire\Pages\ProductShow;
use App\Livewire\Pages\Shop;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::livewire('/shop', Shop::class)->name('shop');
Route::livewire('/kategori/{category:slug}', Shop::class)->name('categories.show');
Route::livewire('/koleksi/{collection:slug}', Shop::class)->name('collections.show');
Route::livewire('/produk/{product}', ProductShow::class)->name('products.show');
// Keranjang (tamu boleh). Checkout butuh masuk; keranjang tamu digabung ke akun saat masuk.
Route::livewire('/keranjang', CartPage::class)->name('cart');
Route::livewire('/halaman/{slug}', PageShow::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('pages.show');

// Akun pembeli. Admin tidak bisa masuk lewat sini (lihat LoginCustomer dan LogInPasswordlessCustomer);
// rate limit di setiap Action.
Route::middleware('guest')->group(function (): void {
    Route::livewire('/daftar', Register::class)->name('register');
    Route::livewire('/masuk', SignIn::class)->name('login');
    Route::livewire('/masuk/password', Login::class)->name('login.password');
    Route::post('/masuk/google', GoogleRedirectController::class)->middleware('throttle:10,1')->name('login.google');
    Route::get('/masuk/google/callback', GoogleCallbackController::class)->middleware('throttle:20,1')->name('login.google.callback');
    Route::livewire('/lupa-password', ForgotPassword::class)->name('password.request');
    Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', LogoutController::class)->name('logout');
    Route::livewire('/email/verifikasi', VerifyEmailNotice::class)->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::livewire('/akun', AccountDashboard::class)->middleware('verified')->name('account');
    Route::livewire('/akun/alamat', AccountAddresses::class)->middleware('verified')->name('account.addresses');
    Route::livewire('/akun/pesanan', AccountOrders::class)->middleware('verified')->name('account.orders');
    Route::livewire('/akun/pesanan/{order}', OrderShow::class)->middleware('verified')->name('orders.show');
    Route::livewire('/checkout', CheckoutPage::class)->middleware('verified')->name('checkout');
});

// Daftar email. Tautan bertanda tangan; tombol konfirmasi di halaman supaya pemindai tautan tidak ikut mengeklik.
Route::livewire('/newsletter/konfirmasi/{token}', NewsletterConfirm::class)->name('newsletter.confirm');
Route::post('/newsletter/konfirmasi/{token}', ConfirmSubscriptionController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('newsletter.confirm.submit');
Route::livewire('/berhenti-langganan/{token}', Unsubscribe::class)->name('newsletter.unsubscribe');
Route::post('/berhenti-langganan/{token}', OneClickUnsubscribeController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('newsletter.unsubscribe.one-click');

require __DIR__.'/admin.php';
