<?php

declare(strict_types=1);

use App\Actions\Cart\AddToCart;
use App\Actions\Cart\CapCartQuantities;
use App\Actions\Cart\GetCartContents;
use App\Actions\Cart\MergeGuestCart;
use App\Actions\Cart\RemoveCartItem;
use App\Actions\Cart\UpdateCartItem;
use App\Livewire\Admin\Site\ThemeEditor;
use App\Livewire\Pages\CartPage;
use App\Livewire\Pages\ProductShow;
use App\Models\Cart;
use App\Models\CartAddition;
use App\Models\CartItem;
use App\Models\PageView;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Cart\CartLimits;
use App\Support\Cart\CartResolver;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

const CART_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

function cartVariant(int $stock = 5, int $price = 150000, array $productAttributes = []): ProductVariant
{
    $product = catalogProduct($productAttributes, [['M', 'hitam', $price, $stock]]);

    return $product->variants()->firstOrFail();
}

/** Keranjang tamu dengan token yang diketahui, seperti yang dibuat CartResolver. */
function guestCart(string $token): Cart
{
    return Cart::query()->create([
        'session_token' => CartResolver::hash($token),
        'expires_at' => now()->addDays(30),
    ]);
}

function addToCart(int $variantId, int $quantity = 1): CartItem
{
    return app(AddToCart::class)->handle($variantId, $quantity, '198.51.100.1');
}

function cartError(Closure $callback): string
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return (string) collect($exception->errors())->flatten()->first();
    }

    throw new RuntimeException('Tidak ada ValidationException.');
}

it('lets a guest add to cart and keeps only a hash of the cookie token', function (): void {
    $variant = cartVariant();

    $item = addToCart($variant->id, 2);

    $cart = Cart::query()->sole();
    expect($cart->user_id)->toBeNull()
        ->and($cart->expires_at->isFuture())->toBeTrue()
        ->and($item->quantity)->toBe(2);

    $cookie = Cookie::queued(config('cart.guest_cookie'));
    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getValue())->toMatch('/^[A-Za-z0-9]{40}$/')
        ->and($cart->session_token)->toBe(hash('sha256', $cookie->getValue()))
        ->and($cart->session_token)->not->toBe($cookie->getValue());
});

it('adds to the cart from the product page and counts it for analytics', function (): void {
    $variant = cartVariant(stock: 5, price: 175000);
    $product = $variant->product()->firstOrFail();

    Livewire::test(ProductShow::class, ['product' => $product->slug])
        ->call('addToCart', $variant->id, 2)
        ->assertDispatched('cart-updated', count: 2);

    expect(CartItem::query()->sole()->quantity)->toBe(2)
        ->and(CartAddition::query()->sole())
        ->product_id->toBe($product->id)
        ->quantity->toBe(2);
});

it('shows the guest cart with prices read from the variant, not from the request', function (): void {
    $token = Str::random(40);
    $variant = cartVariant(price: 150000);
    $variant->product()->update(['name' => 'Kaos Uji Keranjang']);
    CartItem::query()->create(['cart_id' => guestCart($token)->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);

    // Harga berubah setelah barang masuk keranjang: keranjang selalu memakai harga terbaru.
    $variant->update(['price' => 120000]);

    $this->withCookie(config('cart.guest_cookie'), $token)
        ->get(route('cart'))
        ->assertOk()
        ->assertSeeLivewire(CartPage::class)
        ->assertSee('Kaos Uji Keranjang')
        ->assertSee('Rp240.000')
        ->assertDontSee('Rp300.000')
        ->assertSee('data-cart-count>2<', false);

    // Tanpa cookie (atau cookie orang lain) keranjangnya tidak terlihat.
    $this->defaultCookies = [];
    $this->get(route('cart'))->assertOk()->assertDontSee('Kaos Uji Keranjang')->assertSee(__('store.cart.empty_title'));
    $this->withCookie(config('cart.guest_cookie'), Str::random(40))->get(route('cart'))->assertDontSee('Kaos Uji Keranjang');
});

it('ignores a price sent by the browser', function (): void {
    $variant = cartVariant(price: 150000);
    $product = $variant->product()->firstOrFail();

    // Argumen tambahan (mis. harga palsu) tidak dipakai; hanya id varian & jumlah.
    Livewire::test(ProductShow::class, ['product' => $product->slug])->call('addToCart', $variant->id, 1, 1000);

    expect(CartItem::query()->sole()->getAttributes())->not->toHaveKey('price');
    expect(app(GetCartContents::class)->handle(Cart::query()->sole())->subtotal())->toBe(150000);
});

it('rejects sold out variants', function (): void {
    $variant = cartVariant(stock: 0);

    expect(cartError(fn () => addToCart($variant->id)))->toBe(__('store.cart.sold_out'))
        ->and(Cart::query()->count())->toBe(0);
});

it('rejects inactive, unpublished, and deleted products and deleted variants', function (string $case): void {
    $variant = cartVariant();
    match ($case) {
        'inactive' => $variant->product()->update(['is_active' => false]),
        'unpublished' => $variant->product()->update(['published_at' => now()->addDay()]),
        'deleted product' => $variant->product()->firstOrFail()->delete(),
        'deleted variant' => $variant->delete(),
    };

    expect(cartError(fn () => addToCart($variant->id)))->toBe(__('store.cart.unavailable'))
        ->and(Cart::query()->count())->toBe(0);
})->with(['inactive', 'unpublished', 'deleted product', 'deleted variant']);

it('rejects unknown variants and invalid quantities', function (): void {
    $variant = cartVariant();

    expect(cartError(fn () => addToCart(999999)))->toBe(__('store.cart.unavailable'))
        ->and(cartError(fn () => addToCart($variant->id, 0)))->toBe(__('store.cart.invalid_quantity'))
        ->and(cartError(fn () => addToCart($variant->id, -3)))->toBe(__('store.cart.invalid_quantity'));

    $product = $variant->product()->firstOrFail();
    Livewire::test(ProductShow::class, ['product' => $product->slug])->call('addToCart', (string) $variant->id, '2');
    expect(CartItem::query()->count())->toBe(0);
});

it('caps the quantity at the stock, including what is already in the cart', function (): void {
    $variant = cartVariant(stock: 3);

    addToCart($variant->id, 2);

    expect(cartError(fn () => addToCart($variant->id, 2)))
        ->toBe(__('store.cart.stock_limit', ['stock' => 3]).' '.__('store.cart.already_in_cart', ['count' => 2]));

    addToCart($variant->id, 1);
    expect(CartItem::query()->sole()->quantity)->toBe(3);
});

it('caps the quantity at the max per item, configurable from the CMS', function (): void {
    $variant = cartVariant(stock: 50);

    expect(cartError(fn () => addToCart($variant->id, 11)))->toBe(__('store.cart.max_per_item', ['max' => 10]));

    SiteSetting::for('store')->update(['published' => ['max_per_item' => 3]]);
    app(SiteSettings::class)->refresh();

    expect(cartError(fn () => addToCart($variant->id, 4)))->toBe(__('store.cart.max_per_item', ['max' => 3]));
    expect(addToCart($variant->id, 3)->quantity)->toBe(3);
});

it('limits the number of different products in one cart', function (): void {
    config(['cart.max_lines' => 2]);
    $variants = collect(range(1, 3))->map(fn (): ProductVariant => cartVariant());

    addToCart($variants[0]->id);
    addToCart($variants[1]->id);

    expect(cartError(fn () => addToCart($variants[2]->id)))->toBe(__('store.cart.too_many_lines', ['max' => 2]));
});

it('rate limits adding to the cart per IP', function (): void {
    config(['cart.add_per_minute' => 2]);
    $variant = cartVariant(stock: 50);

    addToCart($variant->id);
    addToCart($variant->id);

    expect(cartError(fn () => addToCart($variant->id)))->toContain('Coba lagi');
    RateLimiter::clear('cart-add:198.51.100.1');
});

it('updates and removes items only in the visitor\'s own cart', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $variant = cartVariant(stock: 5);

    $this->actingAs($owner);
    $item = addToCart($variant->id, 1);
    $ownerCart = Cart::query()->where('user_id', $owner->id)->sole();

    $this->actingAs($intruder);
    app(CartResolver::class)->flush();
    $intruderCart = app(CartResolver::class)->currentOrCreate();

    expect(fn () => app(UpdateCartItem::class)->handle($intruderCart, $item->id, 4))->toThrow(ModelNotFoundException::class);
    app(RemoveCartItem::class)->handle($intruderCart, $item->id);

    Livewire::test(CartPage::class)->call('updateQuantity', $item->id, 4)->call('remove', $item->id);

    expect($item->fresh()->quantity)->toBe(1)
        ->and($ownerCart->items()->count())->toBe(1);

    // Pemiliknya bisa.
    $this->actingAs($owner);
    Livewire::test(CartPage::class)
        ->call('updateQuantity', $item->id, 4)
        ->assertDispatched('cart-updated', count: 4)
        ->assertSee('Rp600.000');
    Livewire::test(CartPage::class)->call('updateQuantity', $item->id, 6)->assertSet('error', __('store.cart.stock_limit', ['stock' => 5]));
    Livewire::test(CartPage::class)->call('remove', $item->id)->assertDispatched('cart-updated', count: 0);
    expect(CartItem::query()->count())->toBe(0);
});

it('caps cart quantities when stock drops and warns on the cart page', function (): void {
    $user = User::factory()->create();
    $variant = cartVariant(stock: 5);
    $this->actingAs($user);
    $item = addToCart($variant->id, 4);

    $variant->update(['stock' => 2]);

    Livewire::test(CartPage::class)
        ->assertSee(__('store.cart.quantity_capped', ['name' => $variant->product->name, 'variant' => 'Hitam / M', 'count' => 2]));

    expect($item->fresh()->quantity)->toBe(2);

    $variant->update(['stock' => 0]);
    expect(app(CapCartQuantities::class)->handle(Cart::query()->sole()))->toBe([]);
    Livewire::test(CartPage::class)->assertSee(__('store.cart.sold_out_note'));
    expect($item->fresh()->quantity)->toBe(2);
});

it('does not count unavailable items in the subtotal', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    $kept = cartVariant(price: 100000);
    $gone = cartVariant(price: 200000);
    addToCart($kept->id);
    addToCart($gone->id);

    $gone->product()->update(['is_active' => false]);

    $contents = app(GetCartContents::class)->handle(Cart::query()->sole());
    expect($contents->subtotal())->toBe(100000)->and($contents->hasUnavailable())->toBeTrue();
    Livewire::test(CartPage::class)->assertSee(__('store.cart.unavailable_note'));
});

it('merges the guest cart into the account cart on login, summing and capping quantities', function (): void {
    $user = User::factory()->create();
    $shared = cartVariant(stock: 4);
    $guestOnly = cartVariant(stock: 10);
    $soldOut = cartVariant(stock: 1);

    $userCart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create(['cart_id' => $userCart->id, 'product_variant_id' => $shared->id, 'quantity' => 3]);

    $token = Str::random(40);
    $guest = guestCart($token);
    CartItem::query()->create(['cart_id' => $guest->id, 'product_variant_id' => $shared->id, 'quantity' => 2]);
    CartItem::query()->create(['cart_id' => $guest->id, 'product_variant_id' => $guestOnly->id, 'quantity' => 2]);
    CartItem::query()->create(['cart_id' => $guest->id, 'product_variant_id' => $soldOut->id, 'quantity' => 1]);
    $soldOut->update(['stock' => 0]);

    request()->cookies->set(config('cart.guest_cookie'), $token);
    Auth::guard('web')->login($user);

    expect(Cart::query()->find($guest->id))->toBeNull()
        ->and($userCart->items()->pluck('quantity', 'product_variant_id')->all())
        ->toBe([$shared->id => 4, $guestOnly->id => 2]);

    // Cookie tamu dihapus.
    expect(Cookie::queued(config('cart.guest_cookie'))?->getExpiresTime())->toBeLessThan(time());
});

it('keeps the guest cart for logins without a guest cookie and ignores admins', function (): void {
    $variant = cartVariant();
    $token = Str::random(40);
    $guest = guestCart($token);
    CartItem::query()->create(['cart_id' => $guest->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);

    Auth::guard('web')->login(User::factory()->create());
    expect(Cart::query()->find($guest->id))->not->toBeNull();

    request()->cookies->set(config('cart.guest_cookie'), $token);
    Auth::guard('web')->login(User::factory()->admin()->create());
    expect(Cart::query()->find($guest->id))->not->toBeNull()
        ->and(Cart::query()->whereNotNull('user_id')->count())->toBe(0);
});

it('merges into the max per item limit', function (): void {
    config(['cart.max_per_item' => 3]);
    $user = User::factory()->create();
    $variant = cartVariant(stock: 50);
    $guest = guestCart(Str::random(40));
    CartItem::query()->create(['cart_id' => $guest->id, 'product_variant_id' => $variant->id, 'quantity' => 3]);
    $userCart = Cart::query()->create(['user_id' => $user->id]);
    CartItem::query()->create(['cart_id' => $userCart->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);

    app(MergeGuestCart::class)->handle($guest, $user);

    expect($userCart->items()->sole()->quantity)->toBe(3);
});

it('does not use expired guest carts and prunes them on schedule', function (): void {
    $variant = cartVariant();
    $token = Str::random(40);
    $expired = guestCart($token);
    $expired->update(['expires_at' => now()->subDay()]);
    CartItem::query()->create(['cart_id' => $expired->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
    $fresh = guestCart(Str::random(40));
    $userCart = Cart::query()->create(['user_id' => User::factory()->create()->id]);

    $this->withCookie(config('cart.guest_cookie'), $token)->get(route('cart'))->assertSee(__('store.cart.empty_title'));

    $this->artisan('neoskara:prune-carts')->assertSuccessful();

    expect(Cart::query()->pluck('id')->sort()->values()->all())->toBe(collect([$fresh->id, $userCart->id])->sort()->values()->all())
        ->and(CartItem::query()->count())->toBe(0);
});

it('shows the cart count in the navbar and links to the cart page', function (): void {
    $this->get('/')->assertOk()->assertSee('href="'.route('cart').'"', false)->assertSee('data-cart-count>0<', false);

    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart(cartVariant()->id, 3);

    $this->get('/')->assertSee('data-cart-count>3<', false);
});

it('replaces the disabled cart button on the product page', function (): void {
    $variant = cartVariant();
    $product = $variant->product()->firstOrFail();

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertSee('data-add-to-cart', false)
        ->assertSee(__('store.cart.added_title'))
        ->assertSee(__('store.cart.view_cart'));
});

it('lets the cart page be visited and records the visit, without personal data', function (): void {
    $this->withHeader('User-Agent', CART_UA)->get(route('cart'))->assertOk();

    expect(PageView::query()->sole()->path)->toBe('/keranjang');
});

it('deletes the account cart with the account', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart(cartVariant()->id);

    $user->delete();

    expect(Cart::query()->count())->toBe(0)->and(CartItem::query()->count())->toBe(0);
});

it('can be configured from the theme editor with draft and publish', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ThemeEditor::class)
        ->set('store.max_per_item', 500)
        ->assertHasErrors('store.max_per_item')
        ->set('store.max_per_item', 4)
        ->assertHasNoErrors();

    expect(SiteSetting::for('store')->draft)->toBe(['max_per_item' => 4])
        ->and(app(CartLimits::class)->maxPerItem())->toBe(10);

    Livewire::test(ThemeEditor::class)->call('publish');
    app(SiteSettings::class)->refresh();

    expect(app(CartLimits::class)->maxPerItem())->toBe(4);
});
