<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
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

        View::composer('components.footer', function (\Illuminate\View\View $view): void {
            $view->with('footerCategories', Category::query()->topLevel()->ordered()->get());
        });
    }
}
