<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;

/**
 * sitemap.xml untuk mesin pencari dan agen AI: halaman toko, produk aktif, kategori, koleksi,
 * dan halaman CMS yang sudah diterbitkan. Halaman akun, keranjang, dan checkout sengaja tidak masuk.
 */
final class SitemapController
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('shop'), 'lastmod' => null],
        ];

        Product::query()->active()->orderBy('id')->get(['slug', 'updated_at'])
            ->each(function (Product $product) use (&$urls): void {
                $urls[] = ['loc' => route('products.show', $product), 'lastmod' => $product->updated_at];
            });

        Category::query()->orderBy('id')->get(['slug', 'updated_at'])
            ->each(function (Category $category) use (&$urls): void {
                $urls[] = ['loc' => route('categories.show', $category), 'lastmod' => $category->updated_at];
            });

        Collection::query()->released()->orderBy('id')->get(['slug', 'updated_at'])
            ->each(function (Collection $collection) use (&$urls): void {
                $urls[] = ['loc' => route('collections.show', $collection), 'lastmod' => $collection->updated_at];
            });

        Page::query()->custom()->whereNotNull('published')->orderBy('id')->get(['slug', 'published_at'])
            ->each(function (Page $page) use (&$urls): void {
                $urls[] = ['loc' => route('pages.show', $page->slug), 'lastmod' => $page->published_at];
            });

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
