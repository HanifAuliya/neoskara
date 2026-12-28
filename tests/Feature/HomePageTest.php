<?php

declare(strict_types=1);

use App\Enums\PageKind;
use App\Livewire\Pages\Home;
use App\Models\Category;
use App\Models\Product;
use App\Support\BlockSchema;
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

it('opens the home page with the full-width hero banner', function (): void {
    expect(HomeContent::defaultBlocks()[0]['type'])->toBe('hero')
        ->and(HomeContent::defaultBlocks()[0]['settings']['media_position'])->toBe('background');

    $this->get('/')->assertOk()->assertSeeInOrder(['hero-banner', 'images/lookbook/hoodie-zip-nskr.jpg', 'id="hero-title"'], false);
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

it('has a view for every block and element type', function (): void {
    foreach (HomeContent::BLOCK_TYPES as $type) {
        expect(view()->exists('blocks.'.$type))->toBeTrue($type);
    }
    foreach (BlockSchema::ELEMENT_TYPES as $type) {
        expect(view()->exists('blocks.elements.'.$type))->toBeTrue($type);
    }
});

it('has a template for every block type each page kind allows', function (PageKind $kind): void {
    foreach ($kind->blockTypes() as $type) {
        expect(HomeContent::template($type))->not->toBeNull($type);
    }
})->with(PageKind::cases());

it('applies the image focus point to photos', function (): void {
    $this->get('/')->assertSee('object-position: 50% 50%', false);
});
