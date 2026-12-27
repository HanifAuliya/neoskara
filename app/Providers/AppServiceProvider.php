<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Menangkap N+1 di lokal dan test; di production tidak boleh membuat halaman error.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Dipakai middleware `can:access-admin` di semua route /admin; aksi per model dicek lagi lewat Policy.
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());

        View::composer('components.footer', function (\Illuminate\View\View $view): void {
            $view->with('footerCategories', Category::query()->topLevel()->ordered()->get());
        });
    }
}
