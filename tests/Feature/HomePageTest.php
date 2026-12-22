<?php

declare(strict_types=1);

use App\Livewire\Pages\Home;
use App\Support\DummyCatalog;
use App\Support\HomeContent;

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

it('lists the dummy products with formatted prices and filters', function (): void {
    $response = $this->get('/');

    foreach (DummyCatalog::latestDrop() as $product) {
        $response->assertSee($product['name']);
    }

    foreach (DummyCatalog::categories() as $category) {
        $response->assertSee($category['name']);
    }

    $response->assertSee('Rp159.000')->assertSee('Pre-order');
});

it('only keeps block types that have a view', function (): void {
    foreach (HomeContent::blocks() as $block) {
        expect(view()->exists('home.blocks.'.$block['type']))->toBeTrue();
    }
});

it('applies the image focus point to photos', function (): void {
    $this->get('/')->assertSee('object-position: 50% 50%', false);
});
