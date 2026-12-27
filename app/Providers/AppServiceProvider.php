<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Site\GetSiteRegions;
use App\Models\User;
use App\Support\SitePreview;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SitePreview::class);
        $this->app->scoped(SiteSettings::class);
    }

    public function boot(): void
    {
        // Menangkap N+1 di lokal dan test; di production tidak boleh membuat halaman error.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Dipakai middleware `can:access-admin` di semua route /admin; aksi per model dicek lagi lewat Policy.
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());

        // Header & footer toko disusun dari blok (diatur di CMS > Tampilan situs).
        View::composer(['layouts.app', 'layouts::app'], function (\Illuminate\View\View $view): void {
            $view->with('siteRegions', app(GetSiteRegions::class)->handle());
            $view->with('siteTheme', app(SiteSettings::class)->theme());
        });
    }
}
