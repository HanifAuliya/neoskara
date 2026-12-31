<?php

declare(strict_types=1);

use App\Enums\PageKind;
use App\Livewire\Pages\Home;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\BlockSchema;
use App\Support\HomeContent;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SitePagesSeeder;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('renders the home page with the store layout', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeLivewire(Home::class)
        ->assertSee('images/brand/wordmark-black.png')
        ->assertSee(__('store.nav.shop'))
        ->assertSee(__('store.nav.open_menu'))
        ->assertSee(__('store.footer.address'))
        ->assertDontSee('Laravel has an incredibly rich ecosystem');
});

it('opens the home page with the full-width hero banner', function (): void {
    expect(HomeContent::defaultBlocks()[0]['type'])->toBe('hero')
        ->and(HomeContent::defaultBlocks()[0]['settings']['media_position'])->toBe('background');

    $this->get('/')->assertOk()->assertSeeInOrder(['hero-banner', 'images/lookbook/kampanye-saveborneo.jpg', 'id="hero-title"', 'Shop here'], false);
});

it('renders every home block in order', function (): void {
    $this->get('/')->assertSeeInOrder([
        'id="hero-title"',
        'id="shop"',
        'id="saveborneo"',
        '>Find us</h2>',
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

it('seeds the About Us, Community, and Archive pages without overwriting edits', function (): void {
    $this->seed(SitePagesSeeder::class);

    $this->get('/halaman/about-us')->assertOk()->assertSee('about us')->assertSee('#WeBelieve', false)->assertSee('images/lookbook/about-us.jpg');
    $this->get('/halaman/community')->assertOk()->assertSee('#NeoFCteam')->assertSee('images/community/neofcteam-10.jpg');
    $this->get('/halaman/archive')->assertOk()->assertSee('Garuda Series')->assertSee('#TheOrangeCat')->assertSee(__('store.archive.next'));

    Page::query()->where('slug', 'about-us')->update(['title' => 'Tentang kami']);
    $this->seed(SitePagesSeeder::class);

    expect(Page::query()->where('slug', 'about-us')->value('title'))->toBe('Tentang kami');
});

it('shows the social links in the footer and the WhatsApp button only with a number', function (): void {
    $this->get('/')
        ->assertSee('https://www.instagram.com/neoskara/', false)
        ->assertSee('https://www.threads.com/@neoskara', false)
        ->assertDontSee('data-whatsapp', false);

    $footer = Page::footer();
    $blocks = $footer->publishedBlocks();
    foreach ($blocks as $i => $block) {
        if ($block['type'] === 'socials') {
            $blocks[$i]['content']['whatsapp'] = '0812-3456-7890';
        }
    }
    $footer->update(['published' => $blocks]);

    $this->get('/')->assertSee('https://wa.me/6281234567890', false);
});
