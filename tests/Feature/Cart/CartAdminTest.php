<?php

declare(strict_types=1);

use App\Actions\Analytics\GetAnalyticsReport;
use App\Actions\Analytics\RecordCartAddition;
use App\Actions\Cart\AddToCart;
use App\Enums\AnalyticsPeriod;
use App\Livewire\Admin\Site\ThemeEditor;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartAddition;
use App\Models\CartItem;
use App\Models\PageView;
use App\Models\User;
use App\Support\Analytics\AnalyticsReport;
use App\Support\Analytics\DateRange;
use App\Support\SiteTexts;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('shows the customer\'s addresses and current cart read-only in the CMS', function (): void {
    $customer = User::factory()->create();
    $address = new Address([
        'label' => 'Rumah', 'recipient_name' => 'Siti Aminah', 'phone' => '081234567890', 'province' => 'Kalimantan Selatan',
        'city' => 'Hulu Sungai Tengah', 'district' => 'Barabai', 'postal_code' => '71311', 'street' => 'Jl. Murakata No. 12',
    ]);
    $address->user_id = $customer->id;
    $address->is_default = true;
    $address->save();

    $product = catalogProduct(['name' => 'Hoodie Keranjang Admin'], [['L', 'hitam', 250000, 1]]);
    $cart = Cart::query()->create(['user_id' => $customer->id]);
    CartItem::query()->create(['cart_id' => $cart->id, 'product_variant_id' => $product->variants()->firstOrFail()->id, 'quantity' => 3]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.customers.show', $customer->id))
        ->assertOk()
        ->assertSee('Siti Aminah')
        ->assertSee('Jl. Murakata No. 12')
        ->assertSee('Hoodie Keranjang Admin')
        ->assertSee('Rp750.000')
        ->assertSee(__('admin.customers.cart_exceeds'))
        // Hanya dibaca: tidak ada tombol ubah/hapus alamat atau keranjang.
        ->assertDontSee('wire:click="remove', false);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.customers.show', User::factory()->create()->id))
        ->assertSee(__('admin.customers.no_addresses'))
        ->assertSee(__('admin.customers.cart_empty'));
});

it('lists the new cart and address texts in the CMS and overrides them after publishing', function (): void {
    foreach (['store.cart.title', 'store.cart.empty_title', 'store.cart.added_title', 'store.cart.max_per_item', 'store.address.title', 'store.account.orders_empty'] as $key) {
        expect(SiteTexts::KEYS)->toHaveKey($key);
        expect(__('admin.theme.texts.'.SiteTexts::field($key)))->not->toStartWith('admin.');
        expect(__($key))->not->toBe($key);
    }

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ThemeEditor::class)
        ->set('texts.store__cart__empty_title', 'Belum ada yang dipilih')
        ->set('texts.store__cart__max_per_item', 'Paling banyak :max ya')
        ->assertHasNoErrors()
        ->call('publish');

    auth()->logout();
    $this->get(route('cart'))->assertOk()->assertSee('Belum ada yang dipilih');

    $variant = catalogProduct([], [['M', 'hitam', 100000, 50]])->variants()->firstOrFail();
    $message = '';
    try {
        app(AddToCart::class)->handle($variant->id, 11, '203.0.113.9');
    } catch (ValidationException $exception) {
        $message = (string) collect($exception->errors())->flatten()->first();
    }
    expect($message)->toBe('Paling banyak 10 ya');
});

it('every whitelisted text has a default and a CMS label', function (): void {
    foreach (array_keys(SiteTexts::KEYS) as $key) {
        expect(__($key))->not->toBe($key, "Teks bawaan {$key} tidak ada di lang/id/store.php");
        expect(__('admin.theme.texts.'.SiteTexts::field($key)))->not->toStartWith('admin.theme.texts.', "Label CMS {$key} tidak ada");
    }
});

it('shows add to cart counts per product in the analytics dashboard', function (): void {
    $product = catalogProduct(['name' => 'Kaos Paling Dicari'], [['M', 'hitam', 100000, 50]]);
    $variant = $product->variants()->firstOrFail();
    $record = app(RecordCartAddition::class);

    $record->handle($variant, 2, Request::create('/'));
    $record->handle($variant, 1, Request::create('/'));
    // Admin dan DNT tidak dihitung.
    $dnt = Request::create('/', server: ['HTTP_DNT' => '1']);
    expect($record->handle($variant, 1, $dnt))->toBeNull();

    $report = app(GetAnalyticsReport::class)->build(DateRange::forPeriod(AnalyticsPeriod::Month));
    expect($report->cartAdds)->toBe([['id' => $product->id, 'name' => 'Kaos Paling Dicari', 'adds' => 2, 'quantity' => 3]]);

    // Cache lama tanpa kunci cart_adds tetap terbaca.
    $old = $report->toArray();
    unset($old['cart_adds']);
    expect(AnalyticsReport::fromArray($old)->cartAdds)->toBe([]);

    // Tabel dasbor tampil kalau ada kunjungan di rentang itu.
    PageView::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertSee(__('admin.analytics.cart_adds'))
        ->assertSee('Kaos Paling Dicari');
});

it('prunes old add to cart counts with the page views', function (): void {
    $product = catalogProduct();
    CartAddition::query()->create(['product_id' => $product->id, 'quantity' => 1, 'added_on' => now()->subDays(400)->toDateString()]);
    CartAddition::query()->create(['product_id' => $product->id, 'quantity' => 1, 'added_on' => now()->toDateString()]);

    $this->artisan('neoskara:prune-page-views')->assertSuccessful();

    expect(CartAddition::query()->count())->toBe(1);
});
