<?php

declare(strict_types=1);

use App\Actions\Admin\Orders\ChangeOrderStatus;
use App\Actions\Checkout\GetShippingRates;
use App\Actions\Checkout\PlaceOrder;
use App\Enums\OrderEmail;
use App\Enums\OrderStatus;
use App\Livewire\Account\Orders as AccountOrders;
use App\Livewire\Account\OrderShow;
use App\Livewire\Admin\Orders\Index as AdminOrderIndex;
use App\Livewire\Admin\Orders\Show as AdminOrderShow;
use App\Mail\OrderStatusMail;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\InvalidOrderTransition;
use App\Services\OrderStatusService;
use App\Shipping\ShippingDestination;
use App\Support\Orders\OrderEmailSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Pesanan menunggu pembayaran dengan stok sudah direservasi (seperti hasil PlaceOrder).
 */
function managedOrder(?User $user = null, ?ProductVariant $variant = null, int $quantity = 2, string $number = 'NSK-20270104-ABCDE'): Order
{
    $user ??= User::factory()->create(['name' => 'Siti Aminah']);
    $variant ??= catalogProduct(['name' => 'Kaos Kota Apam'], [['M', 'hitam', 100000, 5]])->variants()->firstOrFail();

    $order = new Order;
    $order->forceFill([
        'number' => $number,
        'user_id' => $user->id,
        'email' => $user->email,
        'phone' => '081234567890',
        'status' => OrderStatus::PendingPayment,
        'subtotal_amount' => 100000 * $quantity,
        'shipping_amount' => 12000,
        'discount_amount' => 0,
        'total_amount' => 100000 * $quantity + 12000,
        'weight_grams' => 250 * $quantity,
        'shipping_address' => [
            'label' => 'Rumah', 'recipient_name' => 'Siti Aminah', 'phone' => '081234567890', 'province' => 'Kalimantan Selatan',
            'city' => 'Hulu Sungai Tengah', 'district' => 'Barabai', 'postal_code' => '71311', 'street' => 'Jl. Murakata No. 12',
        ],
        'shipping_provider' => 'fake',
        'courier_code' => 'jne',
        'courier_name' => 'JNE',
        'courier_service' => 'reg',
        'courier_service_name' => 'Reguler',
        'courier_etd' => '1-2 hari',
        'stock_reserved_until' => now()->addDay(),
    ])->save();

    $item = new OrderItem;
    $item->forceFill([
        'order_id' => $order->id, 'product_variant_id' => $variant->id, 'product_id' => $variant->product_id,
        'product_name' => 'Kaos Kota Apam', 'color_name' => 'Hitam', 'size_code' => 'M', 'sku' => $variant->sku,
        'unit_price' => 100000, 'quantity' => $quantity, 'line_total' => 100000 * $quantity, 'weight_grams' => 250,
    ])->save();
    $variant->decrement('stock', $quantity);

    $history = new OrderStatusHistory;
    $history->forceFill(['order_id' => $order->id, 'from_status' => null, 'to_status' => OrderStatus::PendingPayment, 'actor' => 'customer:'.$user->id])->save();

    return $order->fresh();
}

function moveOrder(Order $order, OrderStatus ...$statuses): Order
{
    foreach ($statuses as $status) {
        $tracking = $status === OrderStatus::Shipped ? ['courier' => 'jne', 'number' => 'JNE1234567890'] : null;
        app(OrderStatusService::class)->transition($order, $status, 'system', null, $tracking);
    }

    return $order->fresh();
}

beforeEach(function (): void {
    Mail::fake();
});

it('lists orders in the CMS with status filter, search, newest first', function (): void {
    $old = managedOrder(number: 'NSK-20270101-AAAAA');
    $old->forceFill(['created_at' => now()->subDays(3)])->save();
    $paid = moveOrder(managedOrder(User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com']), number: 'NSK-20270102-BBBBB'), OrderStatus::Paid);

    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AdminOrderIndex::class)
        ->assertSeeInOrder(['NSK-20270102-BBBBB', 'NSK-20270101-AAAAA'])
        ->set('status', OrderStatus::Paid->value)
        ->assertSee($paid->number)
        ->assertDontSee($old->number)
        ->set('status', '')
        ->set('search', 'budi@')
        ->assertSee($paid->number)
        ->assertDontSee($old->number)
        ->set('search', 'AAAAA')
        ->assertSee($old->number)
        ->assertDontSee($paid->number);

    $this->get(route('admin.orders.index'))->assertOk()->assertSee(__('admin.nav.orders'));
});

it('keeps the order pages admin-only', function (): void {
    $order = managedOrder();

    $this->actingAs($order->user)->get(route('admin.orders.index'))->assertForbidden();
    $this->actingAs($order->user)->get(route('admin.orders.show', $order))->assertForbidden();
    auth()->logout();
    $this->get(route('admin.orders.show', $order))->assertRedirect(route('admin.login'));
});

it('shows items, address, courier, totals, and history on the CMS detail page', function (): void {
    $order = managedOrder();
    $admin = User::factory()->admin()->create(['name' => 'Admin Hanif']);
    $this->actingAs($admin);

    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->set('status', OrderStatus::Paid->value)
        ->set('note', 'Transfer BCA sudah masuk')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee(__('admin.orders.saved', ['status' => OrderStatus::Paid->label()]));

    $this->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('Kaos Kota Apam')
        ->assertSee('Jl. Murakata No. 12')
        ->assertSee('JNE')
        ->assertSee('Rp212.000')
        ->assertSee('Transfer BCA sudah masuk')
        ->assertSee('Admin Admin Hanif')
        ->assertSee('WITA');

    $history = $order->histories()->get()->last();
    expect($history->from_status)->toBe(OrderStatus::PendingPayment)
        ->and($history->to_status)->toBe(OrderStatus::Paid)
        ->and($history->actor)->toBe('admin:'.$admin->id)
        ->and($history->reason)->toBe('Transfer BCA sudah masuk');
});

it('walks an order through the whole happy path and clears the reservation once paid', function (): void {
    $order = managedOrder();
    $order = moveOrder($order, OrderStatus::Paid);

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->stock_reserved_until)->toBeNull();

    // Tidak ikut dilepas job kedaluwarsa setelah dibayar.
    $this->artisan('neoskara:release-expired-orders')->assertSuccessful();

    $order = moveOrder($order, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed);
    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->shipped_at)->not->toBeNull()
        ->and($order->completed_at)->not->toBeNull()
        ->and($order->histories()->count())->toBe(5);
});

it('rejects transitions the state machine does not allow', function (OrderStatus $from, OrderStatus $to): void {
    $order = managedOrder();
    $path = match ($from) {
        OrderStatus::PendingPayment => [],
        OrderStatus::Paid => [OrderStatus::Paid],
        OrderStatus::Shipped => [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped],
        OrderStatus::Completed => [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed],
        OrderStatus::Cancelled => [OrderStatus::Cancelled],
        default => throw new LogicException,
    };
    $order = moveOrder($order, ...$path);

    expect(fn () => app(OrderStatusService::class)->transition($order, $to, 'system'))
        ->toThrow(InvalidOrderTransition::class);
    expect($order->fresh()->status)->toBe($from);
})->with([
    [OrderStatus::PendingPayment, OrderStatus::Shipped],
    [OrderStatus::PendingPayment, OrderStatus::Completed],
    [OrderStatus::Paid, OrderStatus::PendingPayment],
    [OrderStatus::Paid, OrderStatus::Cancelled],
    [OrderStatus::Shipped, OrderStatus::Processing],
    [OrderStatus::Completed, OrderStatus::Refunded],
    [OrderStatus::Cancelled, OrderStatus::Paid],
]);

it('only offers the admin the next legal statuses, never expired', function (): void {
    expect(OrderStatus::PendingPayment->adminNextStatuses())->toBe([OrderStatus::Paid, OrderStatus::Cancelled])
        ->and(OrderStatus::Paid->adminNextStatuses())->toBe([OrderStatus::Processing, OrderStatus::Refunded])
        ->and(OrderStatus::Completed->adminNextStatuses())->toBe([]);

    $order = managedOrder();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->set('status', OrderStatus::Shipped->value)
        ->call('save')
        ->assertHasErrors('status');
    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->set('status', OrderStatus::Expired->value)
        ->call('save')
        ->assertHasErrors('status');

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('requires a courier and tracking number to mark an order shipped', function (): void {
    $order = moveOrder(managedOrder(), OrderStatus::Paid, OrderStatus::Processing);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->set('status', OrderStatus::Shipped->value)
        ->set('tracking_courier', '')
        ->set('tracking_number', '')
        ->call('save')
        ->assertHasErrors(['tracking_courier', 'tracking_number']);
    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->set('status', OrderStatus::Shipped->value)
        ->set('tracking_courier', 'jne')
        ->set('tracking_number', 'bad resi <script>')
        ->call('save')
        ->assertHasErrors('tracking_number');
    expect($order->fresh()->status)->toBe(OrderStatus::Processing);

    // Langsung lewat service juga ditolak.
    expect(fn () => app(OrderStatusService::class)->transition($order, OrderStatus::Shipped, 'system'))
        ->toThrow(InvalidOrderTransition::class, __('admin.orders.errors.tracking_required'));

    Livewire::test(AdminOrderShow::class, ['order' => $order])
        ->assertSet('tracking_courier', 'jne') // kurir pilihan pembeli jadi bawaan
        ->set('status', OrderStatus::Shipped->value)
        ->set('tracking_number', 'jt0012345678')
        ->call('save')
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Shipped)
        ->and($order->tracking_courier)->toBe('jne')
        ->and($order->tracking_number)->toBe('JT0012345678')
        ->and($order->trackingUrl())->toBe('https://cekresi.com/?noresi=JT0012345678');
});

it('returns stock exactly once when an order is cancelled, refunded, or expires', function (): void {
    $variant = catalogProduct([], [['M', 'hitam', 100000, 5]])->variants()->firstOrFail();
    $admin = User::factory()->admin()->create();

    $cancelled = managedOrder(variant: $variant, quantity: 2, number: 'NSK-20270104-CCCCC');
    $refunded = managedOrder(variant: $variant, quantity: 1, number: 'NSK-20270104-RRRRR');
    expect($variant->fresh()->stock)->toBe(2);

    app(ChangeOrderStatus::class)->handle($admin, $cancelled, ['status' => OrderStatus::Cancelled->value, 'note' => 'Pembeli minta batal lewat WA']);
    expect($variant->fresh()->stock)->toBe(4);

    // Klik ganda / tab lama: ditolak, stok tidak bertambah lagi.
    expect(fn () => app(ChangeOrderStatus::class)->handle($admin, $cancelled, ['status' => OrderStatus::Cancelled->value]))
        ->toThrow(ValidationException::class);
    expect($variant->fresh()->stock)->toBe(4);

    // Job kedaluwarsa tidak menyentuh pesanan yang sudah dibatalkan.
    $cancelled->forceFill(['stock_reserved_until' => now()->subMinute()])->save();
    $this->artisan('neoskara:release-expired-orders')->assertSuccessful();
    expect($variant->fresh()->stock)->toBe(4);

    moveOrder($refunded, OrderStatus::Paid, OrderStatus::Refunded);
    expect($variant->fresh()->stock)->toBe(5)
        ->and($refunded->fresh()->refunded_at)->not->toBeNull();
    expect(fn () => moveOrder($refunded, OrderStatus::Refunded))->toThrow(InvalidOrderTransition::class);
    expect($variant->fresh()->stock)->toBe(5);
});

it('lets a stale admin page lose to the status that changed in the meantime', function (): void {
    $order = managedOrder();
    $this->actingAs(User::factory()->admin()->create());
    $page = Livewire::test(AdminOrderShow::class, ['order' => $order])->set('status', OrderStatus::Paid->value);

    // Sementara itu pembeli membatalkan.
    moveOrder($order, OrderStatus::Cancelled);

    $page->call('save')->assertHasErrors('status');
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('lists only the shopper\'s own orders and blocks other people\'s', function (): void {
    $owner = User::factory()->create();
    $mine = moveOrder(managedOrder($owner, number: 'NSK-20270104-MINE1'), OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped);
    $theirs = managedOrder(number: 'NSK-20270104-THEIR');

    $this->actingAs($owner);
    Livewire::test(AccountOrders::class)->assertSee($mine->number)->assertDontSee($theirs->number);
    $this->get(route('account.orders'))->assertOk()->assertSee($mine->number);

    $this->get(route('orders.show', $mine))
        ->assertOk()
        ->assertSee('JNE1234567890')
        ->assertSee('https://cekresi.com/?noresi=JNE1234567890', false)
        ->assertSee(__('store.order.history_title'))
        ->assertSee(OrderStatus::Shipped->label());

    $this->get(route('orders.show', $theirs))->assertForbidden();
    Livewire::test(OrderShow::class, ['order' => $theirs])->assertForbidden();

    auth()->logout();
    $this->get(route('account.orders'))->assertRedirect(route('login'));
});

it('queues a branded email for created, paid, shipped, completed, and cancelled', function (): void {
    $order = managedOrder();
    $order = moveOrder($order, OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed);
    moveOrder(managedOrder(number: 'NSK-20270104-BATAL'), OrderStatus::Cancelled);

    Mail::assertQueued(OrderStatusMail::class, fn (OrderStatusMail $mail): bool => $mail->type === OrderEmail::Paid && $mail->hasTo($order->email));
    Mail::assertQueued(OrderStatusMail::class, fn (OrderStatusMail $mail): bool => $mail->type === OrderEmail::Shipped);
    Mail::assertQueued(OrderStatusMail::class, fn (OrderStatusMail $mail): bool => $mail->type === OrderEmail::Completed);
    Mail::assertQueued(OrderStatusMail::class, fn (OrderStatusMail $mail): bool => $mail->type === OrderEmail::Cancelled);
    // Dikemas tidak punya email.
    Mail::assertQueuedCount(4);

    $shipped = new OrderStatusMail($order, OrderEmail::Shipped);
    $shipped->assertHasSubject(__('mail.order.shipped.subject', ['number' => $order->number]));
    $shipped->assertSeeInHtml('JNE1234567890');
    $shipped->assertSeeInHtml('Kaos Kota Apam');
    $shipped->assertSeeInHtml(route('orders.show', $order));
    $shipped->assertSeeInText('cekresi.com/?noresi=JNE1234567890');
});

it('queues the order received email when checkout places an order', function (): void {
    $user = User::factory()->create();
    $address = new Address(['label' => 'Rumah', 'recipient_name' => 'Siti', 'phone' => '081234567890', 'province' => 'Kalimantan Selatan',
        'city' => 'Hulu Sungai Tengah', 'district' => 'Barabai', 'postal_code' => '71311', 'street' => 'Jl. Murakata No. 12, RT 03']);
    $address->user_id = $user->id;
    $address->is_default = true;
    $address->save();
    $variant = catalogProduct([], [['M', 'hitam', 100000, 5]])->variants()->firstOrFail();
    $cart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);

    $rate = app(GetShippingRates::class)->handle(ShippingDestination::fromAddress($address), $variant->weight_grams, 100000)->rates[0];
    $order = app(PlaceOrder::class)->handle($user, $address->id, $rate->key(), 100000 + $rate->price);

    Mail::assertQueued(OrderStatusMail::class, fn (OrderStatusMail $mail): bool => $mail->type === OrderEmail::Created && $mail->order->is($order));
});

it('respects the email toggles in the CMS', function (): void {
    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(AdminOrderIndex::class)
        ->assertSet('emails.paid', true)
        ->set('emails.paid', false)
        ->call('saveEmails')
        ->assertSee(__('admin.orders.emails_saved'));

    expect(app(OrderEmailSettings::class)->enabled(OrderEmail::Paid))->toBeFalse()
        ->and(app(OrderEmailSettings::class)->enabled(OrderEmail::Shipped))->toBeTrue();

    moveOrder(managedOrder(), OrderStatus::Paid);
    Mail::assertNothingQueued();
});

it('keeps the status change and logs the error when the email cannot be queued', function (): void {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP mati'));
    Log::spy();

    $order = moveOrder(managedOrder(), OrderStatus::Paid);

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->histories()->count())->toBe(2);
    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $context['order'] === $order->number && $context['error'] === 'SMTP mati');
});
