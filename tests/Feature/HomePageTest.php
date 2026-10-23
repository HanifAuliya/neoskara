<?php

declare(strict_types=1);

use App\Livewire\Pages\Home;
use App\Support\DummyCatalog;

it('renders the home page with the store layout', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeLivewire(Home::class)
        ->assertSee('NEOSKARA')
        ->assertSee(__('store.home.latest_drop'))
        ->assertSee(__('store.nav.collections'))
        ->assertSee(__('store.footer.newsletter'))
        ->assertDontSee('Laravel has an incredibly rich ecosystem');
});

it('lists the dummy latest drop products with formatted prices', function (): void {
    $response = $this->get('/');

    foreach (DummyCatalog::latestDrop() as $product) {
        $response->assertSee($product['name']);
    }

    $response->assertSee('Rp149.000')
        ->assertSee(__('store.product.sold_out'));
});
