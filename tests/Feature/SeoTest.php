<?php

declare(strict_types=1);

use App\Models\Product;
use Database\Seeders\CatalogSeeder;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('serves a sitemap with active products only', function (): void {
    $active = Product::query()->active()->firstOrFail();
    $hidden = Product::query()->active()->skip(1)->firstOrFail();
    $hidden->update(['is_active' => false]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('shop'), false)
        ->assertSee(route('products.show', $active), false)
        ->assertDontSee(route('products.show', $hidden), false);
});

it('adds canonical link and organization data to every page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
        ->assertSee('"@type":"ClothingStore"', false);
});

it('adds product structured data on the product page', function (): void {
    $product = Product::query()->active()->firstOrFail();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('"@type":"Product"', false)
        ->assertSee('"priceCurrency":"IDR"', false);
});
