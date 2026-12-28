<?php

declare(strict_types=1);

use App\Livewire\Pages\ProductShow;
use App\Livewire\Pages\Shop;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('shows the shop page with all seeded products', function (): void {
    $response = $this->get(route('shop'))
        ->assertOk()
        ->assertSeeLivewire(Shop::class)
        ->assertSee('<title>'.__('store.catalog.shop_title').' | '.config('app.name').'</title>', false)
        ->assertSee(__('store.catalog.shop_description'));

    foreach (Product::query()->pluck('name') as $name) {
        $response->assertSee($name);
    }
});

it('shows a category page with only its products', function (): void {
    $this->get(route('categories.show', 'kaos'))
        ->assertOk()
        ->assertSee('Kaos Neoskara Indonesia')
        ->assertSee('Kaos #SaveBorneo')
        ->assertDontSee('Hoodie Zip NSKR')
        ->assertDontSee('Celana Pendek Stripe');
});

it('shows a collection page with its banner and products', function (): void {
    $this->get(route('collections.show', 'saveborneo'))
        ->assertOk()
        ->assertSee('#SaveBorneo')
        ->assertSee('images/lookbook/kaos-saveborneo-hutan.jpg')
        ->assertSee('Kaos #SaveBorneo')
        ->assertDontSee('Hoodie Zip NSKR');
});

it('returns 404 for unknown categories and collections', function (): void {
    $this->get('/kategori/tidak-ada')->assertNotFound();
    $this->get('/koleksi/tidak-ada')->assertNotFound();
});

it('keeps filters in the query string', function (): void {
    Livewire::withQueryParams(['ukuran' => ['XXL'], 'sort' => 'harga-turun'])
        ->test(Shop::class)
        ->assertSet('sizes', ['XXL'])
        ->assertSee('Kaos #SaveBorneo')
        ->assertDontSee('Hoodie Zip NSKR') // XXL hoodie stoknya 0
        ->set('search', 'neoskara')
        ->assertSee('Kaos Neoskara Indonesia')
        ->assertDontSee('Kaos #SaveBorneo')
        ->call('clearFilters')
        ->assertSet('sizes', [])
        ->assertSee('Hoodie Zip NSKR');
});

it('survives malformed query strings', function (): void {
    $this->get('/shop?ukuran=abc&warna[]=x&min=murah&max=-1&sort=acak')->assertOk();
});

it('shows a product page with price, sizes and size guide', function (): void {
    $this->get(route('products.show', 'hoodie-zip-nskr'))
        ->assertOk()
        ->assertSeeLivewire(ProductShow::class)
        ->assertSee('<title>Hoodie Zip NSKR | '.config('app.name').'</title>', false)
        ->assertSee('Rp389.000')
        ->assertSee('Rp429.000')
        ->assertSee(__('store.product.size_guide'))
        ->assertSee(__('store.product.measurements.chest_cm'))
        ->assertSee(route('checkout'))
        ->assertSee('Fleece cotton 280 gsm')
        ->assertSee(__('store.product.related'));
});

it('labels sold out variants as Habis and disables them', function (): void {
    $html = $this->get(route('products.show', 'hoodie-zip-nskr'))->assertOk()->getContent();

    // Varian S hoodie stoknya 0, M masih ada.
    expect($html)->toMatch('/<button[^>]*\sdisabled[^>]*data-variant="NSK-HZN-HITAM-S"[^>]*aria-label="S, Habis"/')
        ->and($html)->not->toMatch('/<button[^>]*\sdisabled[^>]*data-variant="NSK-HZN-HITAM-M"/');
});

it('shows the sticky mobile buy bar only while the product can be bought', function (): void {
    $this->get(route('products.show', 'hoodie-zip-nskr'))->assertOk()->assertSee('data-sticky-buy', false);

    Product::query()->where('slug', 'hoodie-zip-nskr')->firstOrFail()->variants()->update(['stock' => 0]);

    $this->get(route('products.show', 'hoodie-zip-nskr'))->assertOk()->assertDontSee('data-sticky-buy', false);
});

it('returns 404 for inactive, unpublished, deleted or unknown products', function (): void {
    Product::query()->where('slug', 'hoodie-zip-nskr')->update(['is_active' => false]);
    Product::query()->where('slug', 'celana-pendek-stripe')->update(['published_at' => now()->addWeek()]);
    Product::query()->where('slug', 'kaos-neoskara-indonesia')->firstOrFail()->delete();

    $this->get(route('products.show', 'hoodie-zip-nskr'))->assertNotFound();
    $this->get(route('products.show', 'celana-pendek-stripe'))->assertNotFound();
    $this->get(route('products.show', 'kaos-neoskara-indonesia'))->assertNotFound();
    $this->get('/produk/tidak-ada')->assertNotFound();
});

it('links the navbar and footer to the catalog pages', function (): void {
    // Tautan menu/footer dari CMS disimpan relatif (/shop); daftar kategori di footer dibuat otomatis.
    $this->get(route('shop'))
        ->assertSee('href="/shop"', false)
        ->assertSee('href="'.route('categories.show', 'outer').'"', false)
        ->assertSee('href="/koleksi/saveborneo"', false);
});

it('only offers filter options used on the current page', function (): void {
    // Warna "Hitam garis putih" hanya dipakai celana.
    $this->get(route('collections.show', 'saveborneo'))->assertDontSee('Hitam garis putih');
    $this->get(route('categories.show', 'celana'))->assertSee('Hitam garis putih')->assertDontSee('XXL');
});
