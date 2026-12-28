<?php

declare(strict_types=1);

use App\Actions\Checkout\GetShippingRates;
use App\Actions\Checkout\PlaceOrder;
use App\Enums\OrderStatus;
use App\Livewire\Account\OrderShow;
use App\Livewire\Checkout\CheckoutPage;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Shipping\Fake\FakeShippingProvider;
use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingUnavailable;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/** Alamat di Barabai (kode pos 71311, tarif lokal tiruan). */
function checkoutAddress(User $user, array $attributes = []): Address
{
    $address = new Address(array_merge([
        'label' => 'Rumah', 'recipient_name' => 'Siti Aminah', 'phone' => '081234567890', 'province' => 'Kalimantan Selatan',
        'city' => 'Hulu Sungai Tengah', 'district' => 'Barabai', 'postal_code' => '71311', 'street' => 'Jl. Murakata No. 12, RT 03',
    ], $attributes));
    $address->user_id = $user->id;
    $address->is_default = ! $user->addresses()->exists();
    $address->save();

    return $address;
}

/** @param  list<array{0: ProductVariant, 1: int}>  $lines */
function checkoutCart(User $user, array $lines): Cart
{
    $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
    foreach ($lines as [$variant, $quantity]) {
        CartItem::query()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => $quantity]);
    }

    return $cart;
}

function checkoutVariant(int $price = 150000, int $stock = 5, string $name = 'Kaos Checkout'): ProductVariant
{
    return catalogProduct(['name' => $name], [['M', 'hitam', $price, $stock]])->variants()->firstOrFail();
}

/** Tarif tiruan: Barabai = lokal (setengah harga), dibulatkan per kg. */
function fakeRate(string $courier, string $service, int $grams, bool $local = true): int
{
    foreach (FakeShippingProvider::TABLE[$courier]['services'] as [$code, , $perKg]) {
        if ($code === $service) {
            return FakeShippingProvider::price($perKg, max(1, (int) ceil($grams / 1000)), $local);
        }
    }

    throw new LogicException('Layanan tidak ada.');
}

beforeEach(function (): void {
    config(['shipping.driver' => 'fake', 'shipping.couriers' => ['jne', 'jnt', 'sicepat', 'pos', 'anteraja']]);
    Cache::flush();
});

it('sends guests to sign in before checkout and returns them there afterwards', function (): void {
    $this->get(route('checkout'))->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe(route('checkout'));
});

it('sends shoppers with an empty cart back to the cart', function (): void {
    $this->actingAs(User::factory()->create());

    Livewire::test(CheckoutPage::class)->assertRedirect(route('cart'));
});

it('links the cart to checkout', function (): void {
    $user = User::factory()->create();
    checkoutCart($user, [[checkoutVariant(), 1]]);

    $this->actingAs($user)->get(route('cart'))->assertOk()->assertSee(route('checkout'));
});

it('shows server-side rates, picks the cheapest, and totals subtotal plus shipping', function (): void {
    $user = User::factory()->create();
    checkoutAddress($user);
    $variant = checkoutVariant(price: 150000);
    checkoutCart($user, [[$variant, 2]]);

    $cheapest = fakeRate('pos', 'kilat', 500);

    $this->actingAs($user);
    Livewire::test(CheckoutPage::class)
        ->assertOk()
        ->assertSet('rateKey', 'pos:kilat')
        ->assertSee('JNE')
        ->assertSee('Tujuan: Barabai, Hulu Sungai Tengah, Kalimantan Selatan 71311', false)
        ->assertSee('Rp300.000')
        ->assertSee(Rupiah::format(300000 + $cheapest))
        ->assertSet('shownTotal', 300000 + $cheapest)
        ->set('rateKey', 'jne:yes')
        ->assertSet('shownTotal', 300000 + fakeRate('jne', 'yes', 500));
});

it('places an order: snapshot, reserved stock, history, empty cart', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(price: 150000, stock: 5, name: 'Hoodie Snapshot');
    $cart = checkoutCart($user, [[$variant, 2]]);
    $shipping = fakeRate('jne', 'reg', 500);

    $this->actingAs($user);
    Livewire::test(CheckoutPage::class)
        ->set('rateKey', 'jne:reg')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::query()->with(['items', 'histories'])->sole();
    expect($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->number)->toMatch('/^NSK-\d{8}-[2-9A-HJKMNP-Z]{5}$/')
        ->and($order->user_id)->toBe($user->id)
        ->and($order->email)->toBe($user->email)
        ->and($order->subtotal_amount)->toBe(300000)
        ->and($order->shipping_amount)->toBe($shipping)
        ->and($order->total_amount)->toBe(300000 + $shipping)
        ->and($order->courier_code)->toBe('jne')
        ->and($order->courier_service)->toBe('reg')
        ->and($order->shipping_provider)->toBe('fake')
        ->and($order->shipping_address['street'])->toBe($address->street)
        ->and($order->stock_reserved_until?->isFuture())->toBeTrue()
        ->and($order->items)->toHaveCount(1)
        ->and($order->items[0]->product_name)->toBe('Hoodie Snapshot')
        ->and($order->items[0]->unit_price)->toBe(150000)
        ->and($order->items[0]->line_total)->toBe(300000)
        ->and($order->histories)->toHaveCount(1)
        ->and($order->histories[0]->to_status)->toBe(OrderStatus::PendingPayment);

    expect($variant->fresh()->stock)->toBe(3)
        ->and($cart->items()->count())->toBe(0);

    // Snapshot: mengubah produk dan alamat sesudahnya tidak mengubah pesanan.
    $variant->product->update(['name' => 'Nama Baru']);
    $variant->update(['price' => 999000]);
    $address->update(['street' => 'Jl. Lain Sama Sekali 99']);
    $order->refresh()->load('items');
    expect($order->items[0]->product_name)->toBe('Hoodie Snapshot')
        ->and($order->items[0]->unit_price)->toBe(150000)
        ->and($order->shipping_address['street'])->toBe('Jl. Murakata No. 12, RT 03');

    $this->get(route('orders.show', $order))->assertOk()->assertSee($order->number)->assertSee('Hoodie Snapshot');
    $this->get(route('account'))->assertOk()->assertSee($order->number);
});

it('rejects the order when the total the shopper saw is not the server total', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(price: 150000, stock: 5);
    checkoutCart($user, [[$variant, 1]]);

    expect(fn () => app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', 1000))
        ->toThrow(ValidationException::class, __('store.checkout.total_changed'));

    expect(Order::query()->count())->toBe(0)->and($variant->fresh()->stock)->toBe(5);
});

it('keeps the price from the database even if the shopper tampers with the page total', function (): void {
    $user = User::factory()->create();
    checkoutAddress($user);
    checkoutCart($user, [[checkoutVariant(price: 150000), 1]]);

    $this->actingAs($user);
    // shownTotal dikunci (#[Locked]); browser tidak bisa mengubahnya.
    expect(fn () => Livewire::test(CheckoutPage::class)->set('shownTotal', 1))->toThrow(Exception::class);
});

it('rejects the whole order when stock ran out after it went into the cart', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $short = checkoutVariant(price: 100000, stock: 5, name: 'Kaos Tinggal Satu');
    $fine = checkoutVariant(price: 200000, stock: 5, name: 'Kemeja Aman');
    checkoutCart($user, [[$short, 3], [$fine, 1]]);
    $total = 500000 + fakeRate('jne', 'reg', 1000);
    $short->update(['stock' => 1]);

    try {
        app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', $total);
        $this->fail('Seharusnya ditolak.');
    } catch (ValidationException $exception) {
        expect(collect($exception->errors())->flatten()->implode(' '))->toContain('Kaos Tinggal Satu')->toContain('tinggal 1');
    }

    expect(Order::query()->count())->toBe(0)
        ->and($short->fresh()->stock)->toBe(1)
        ->and($fine->fresh()->stock)->toBe(5)
        ->and(CartItem::query()->count())->toBe(2);
});

it('lets only one of two shoppers buy the last item', function (): void {
    $variant = checkoutVariant(price: 100000, stock: 1);
    $first = User::factory()->create();
    $second = User::factory()->create();
    $firstAddress = checkoutAddress($first);
    $secondAddress = checkoutAddress($second);
    checkoutCart($first, [[$variant, 1]]);
    checkoutCart($second, [[$variant, 1]]);
    $total = 100000 + fakeRate('jne', 'reg', 250);

    app(PlaceOrder::class)->handle($first, $firstAddress->id, 'jne:reg', $total);

    expect(fn () => app(PlaceOrder::class)->handle($second, $secondAddress->id, 'jne:reg', $total))
        ->toThrow(ValidationException::class);
    expect($variant->fresh()->stock)->toBe(0)->and(Order::query()->count())->toBe(1);
});

it('blocks checkout while the cart has an unavailable product', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $gone = checkoutVariant(name: 'Produk Ditarik');
    checkoutCart($user, [[$gone, 1], [checkoutVariant(name: 'Produk Lain'), 1]]);
    $gone->product->update(['is_active' => false]);

    expect(fn () => app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', 0))
        ->toThrow(ValidationException::class, __('store.checkout.cart_has_unavailable'));

    $this->actingAs($user);
    Livewire::test(CheckoutPage::class)->assertSee(__('store.checkout.cart_has_unavailable'));
});

it('only accepts the shopper\'s own address and a rate the server offers', function (): void {
    $user = User::factory()->create();
    checkoutAddress($user);
    $someoneElse = checkoutAddress(User::factory()->create());
    checkoutCart($user, [[checkoutVariant(), 1]]);

    expect(fn () => app(PlaceOrder::class)->handle($user, $someoneElse->id, 'jne:reg', 0))
        ->toThrow(ValidationException::class, __('store.checkout.address_required'));

    expect(fn () => app(PlaceOrder::class)->handle($user, $user->addresses()->firstOrFail()->id, 'gratis:ongkir', 0))
        ->toThrow(ValidationException::class, __('store.checkout.rate_changed'));

    expect(Order::query()->count())->toBe(0);
});

it('shows a friendly message and creates nothing when shipping rates are unavailable', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(stock: 5);
    checkoutCart($user, [[$variant, 1]]);
    app(ShippingProvider::class)->fail();

    $this->actingAs($user);
    Livewire::test(CheckoutPage::class)
        ->assertSee(__('store.checkout.shipping_unavailable'))
        ->assertSet('rateKey', null);

    expect(fn () => app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', 0))
        ->toThrow(ValidationException::class, __('store.checkout.shipping_unavailable'));
    expect(Order::query()->count())->toBe(0)->and($variant->fresh()->stock)->toBe(5);
});

it('never uses fake shipping rates in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    app()->forgetInstance(ShippingProvider::class);

    expect(fn () => app(GetShippingRates::class)->handle(new ShippingDestination('71311', 'Barabai', 'HST', 'Kalsel'), 500))
        ->toThrow(ShippingUnavailable::class);
});

it('drops rates from couriers that are not offered and caches the answer', function (): void {
    config(['shipping.couriers' => ['jne']]);
    $destination = new ShippingDestination('71311', 'Barabai', 'HST', 'Kalsel');

    $quote = app(GetShippingRates::class)->handle($destination, 500);
    expect(array_map(fn ($rate) => $rate->courierCode, $quote->rates))->each->toBe('jne');

    app(ShippingProvider::class)->fail();
    $cached = app(GetShippingRates::class)->handle($destination, 500);
    expect($cached->rates)->toHaveCount(count($quote->rates))
        ->and($cached->destinationLabel)->toBe($quote->destinationLabel);
});

it('limits how many unpaid orders one account can hold', function (): void {
    config(['checkout.max_pending_orders' => 1]);
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(price: 100000, stock: 10);
    $total = 100000 + fakeRate('jne', 'reg', 250);

    checkoutCart($user, [[$variant, 1]]);
    app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', $total);

    checkoutCart($user, [[$variant, 1]]);
    expect(fn () => app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', $total))
        ->toThrow(ValidationException::class, __('store.checkout.too_many_pending', ['max' => 1]));
});

it('lets the shopper cancel an unpaid order once and returns the stock once', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(price: 100000, stock: 5);
    checkoutCart($user, [[$variant, 2]]);
    $order = app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', 200000 + fakeRate('jne', 'reg', 500));
    expect($variant->fresh()->stock)->toBe(3);

    $this->actingAs($user);
    Livewire::test(OrderShow::class, ['order' => $order])
        ->call('cancel')
        ->assertSee(__('store.order.cancelled'))
        ->call('cancel')
        ->assertForbidden();

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->cancelled_at)->not->toBeNull()
        ->and($variant->fresh()->stock)->toBe(5)
        ->and($order->histories()->count())->toBe(2);
});

it('hides orders from other accounts', function (): void {
    $owner = User::factory()->create();
    checkoutCart($owner, [[checkoutVariant(price: 100000), 1]]);
    $order = app(PlaceOrder::class)->handle($owner, checkoutAddress($owner)->id, 'jne:reg', 100000 + fakeRate('jne', 'reg', 250));

    $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();
    $this->get(route('orders.show', 'NSK-00000000-XXXXX'))->assertNotFound();
});

it('expires unpaid orders after the reservation window and returns stock exactly once', function (): void {
    $user = User::factory()->create();
    $address = checkoutAddress($user);
    $variant = checkoutVariant(price: 100000, stock: 5);
    $total = 100000 + fakeRate('jne', 'reg', 250);

    checkoutCart($user, [[$variant, 1]]);
    $old = app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', $total);
    checkoutCart($user, [[$variant, 1]]);
    $fresh = app(PlaceOrder::class)->handle($user, $address->id, 'jne:reg', $total);
    expect($variant->fresh()->stock)->toBe(3);

    $old->forceFill(['stock_reserved_until' => now()->subMinute()])->save();

    $this->artisan('neoskara:release-expired-orders')->assertSuccessful();
    $this->artisan('neoskara:release-expired-orders')->assertSuccessful();

    expect($old->fresh()->status)->toBe(OrderStatus::Expired)
        ->and($fresh->fresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($variant->fresh()->stock)->toBe(4);
});

it('shows the customer\'s orders read-only in the CMS', function (): void {
    $customer = User::factory()->create();
    checkoutCart($customer, [[checkoutVariant(price: 100000), 1]]);
    $order = app(PlaceOrder::class)->handle($customer, checkoutAddress($customer)->id, 'jne:reg', 100000 + fakeRate('jne', 'reg', 250));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.customers.show', $customer->id))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee(OrderStatus::PendingPayment->label());
});

it('saves a new address from checkout and uses it', function (): void {
    $user = User::factory()->create();
    checkoutCart($user, [[checkoutVariant(), 1]]);

    $this->actingAs($user);
    Livewire::test(CheckoutPage::class)
        ->assertSet('showAddressForm', true)
        ->set('form.label', 'Kantor')
        ->set('form.recipient_name', 'Budi')
        ->set('form.phone', '081298765432')
        ->set('form.street', 'Jl. Tebet Raya No. 5')
        ->set('form.city', 'Jakarta Selatan')
        ->set('form.province', 'DKI Jakarta')
        ->set('form.postal_code', '12810')
        ->call('saveAddress')
        ->assertHasNoErrors()
        ->assertSet('showAddressForm', false)
        ->assertSet('addressId', $user->addresses()->sole()->id)
        // Jakarta bukan tarif lokal.
        ->assertSet('shownTotal', 150000 + fakeRate('pos', 'kilat', 250, local: false));
});
