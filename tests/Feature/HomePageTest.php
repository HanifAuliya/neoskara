<?php

declare(strict_types=1);

use App\Livewire\Pages\Home;
use App\Models\Category;
use App\Models\Product;
use App\Support\HomeContent;
use Database\Seeders\CatalogSeeder;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('renders the home page with the store layout', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeLivewire(Home::class)
        ->assertSee('images/brand/logo.png')
        ->assertSee(__('store.nav.shop'))
        ->assertSee(__('store.nav.open_menu'))
        ->assertSee(__('store.footer.address'))
        ->assertDontSee('Laravel has an incredibly rich ecosystem');
});

it('renders every home block in order', function (): void {
    $this->get('/')->assertSeeInOrder([
        'id="hero-title"',
        'id="shop"',
        'id="saveborneo"',
        'id="neofc"',
        'id="tentang"',
        'id="newsletter"',
    ], false);
});

it('lists products and categories from the database', function (): void {
    $response = $this->get('/');

    foreach (Product::query()->active()->pluck('name') as $name) {
        $response->assertSee($name);
    }

    foreach (Category::query()->pluck('name') as $name) {
        $response->assertSee($name);
    }

    $response->assertSee('Rp159.000')
        ->assertSee('Pre-order')
        ->assertSee(route('products.show', 'kaos-saveborneo'))
        ->assertSee(route('shop'));
});

it('hides inactive products from the home page', function (): void {
    Product::query()->where('slug', 'hoodie-zip-nskr')->update(['is_active' => false]);

    $this->get('/')->assertOk()->assertDontSee(route('products.show', 'hoodie-zip-nskr'));
});

it('only keeps block types that have a view', function (): void {
    foreach (HomeContent::blocks() as $block) {
        expect(view()->exists('home.blocks.'.$block['type']))->toBeTrue();
    }
});

it('applies the image focus point to photos', function (): void {
    $this->get('/')->assertSee('object-position: 50% 50%', false);
});
