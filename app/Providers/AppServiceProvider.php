<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Site\GetSiteRegions;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Models\User;
use App\Shipping\Biteship\BiteshipShippingProvider;
use App\Shipping\Fake\FakeShippingProvider;
use App\Shipping\ShippingProvider;
use App\Shipping\UnavailableShippingProvider;
use App\Support\Analytics\VisitorHash;
use App\Support\Cart\CartResolver;
use App\Support\SitePreview;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SitePreview::class);
        $this->app->scoped(SiteSettings::class);
        $this->app->scoped(CartResolver::class);
        $this->app->singleton(VisitorHash::class, fn (): VisitorHash => new VisitorHash((string) config('app.key')));
        $this->app->singleton(ShippingProvider::class, function (): ShippingProvider {
            $driver = (string) config('shipping.driver');

            return match (true) {
                // Ongkir tiruan di production berarti pembeli membayar ongkir yang salah: lebih baik checkout berhenti.
                $driver === 'fake' && $this->app->isProduction() => new UnavailableShippingProvider('SHIPPING_DRIVER=fake tidak boleh dipakai di production.'),
                $driver === 'fake' => new FakeShippingProvider,
                $driver === 'biteship' && blank(config('services.biteship.api_key')) => new UnavailableShippingProvider('BITESHIP_API_KEY belum diisi.'),
                $driver === 'biteship' => new BiteshipShippingProvider(
                    apiKey: (string) config('services.biteship.api_key'),
                    baseUrl: (string) config('services.biteship.base_url'),
                    originPostalCode: (string) config('shipping.origin.postal_code'),
                ),
                default => new UnavailableShippingProvider("Penyedia ongkir [{$driver}] belum dibuat."),
            };
        });
    }

    public function boot(): void
    {
        // Menangkap N+1 di lokal dan test; di production tidak boleh membuat halaman error.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Aturan password pembeli. Cek kebocoran (Have I Been Pwned, k-anonymity) hanya di production
        // supaya test dan lokal tidak memanggil layanan luar.
        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(10)->max(255)->letters()->numbers()->uncompromised()
            : Password::min(10)->max(255)->letters()->numbers());

        // 2FA admin dicek ulang juga di setiap request update komponen Livewire, bukan hanya saat halaman dibuka.
        Livewire::addPersistentMiddleware([EnsureAdminTwoFactor::class]);

        // Dipakai middleware `can:access-admin` di semua route /admin; aksi per model dicek lagi lewat Policy.
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());

        // Header & footer toko disusun dari blok (diatur di CMS > Tampilan situs).
        View::composer(['layouts.app', 'layouts::app'], function (\Illuminate\View\View $view): void {
            $view->with('siteRegions', app(GetSiteRegions::class)->handle());
            $view->with('siteTheme', app(SiteSettings::class)->theme());
        });
    }
}
