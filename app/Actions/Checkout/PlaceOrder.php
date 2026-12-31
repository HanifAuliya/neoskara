<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Cart\GetCartContents;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Shipping\ShippingDestination;
use App\Shipping\ShippingRate;
use App\Shipping\ShippingUnavailable;
use App\Support\Cart\CartLimits;
use App\Support\Checkout\OrderNumber;
use App\Support\Orders\OrderNotifier;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Membuat pesanan dari keranjang akun. Semua angka dihitung di sini dari database dan dari tarif
 * ongkir yang diambil server; browser hanya mengirim id alamat, kunci layanan kurir, dan total
 * yang tadi ia tampilkan (dipakai untuk menolak kalau harga berubah, tidak pernah untuk menghitung).
 *
 * Di dalam satu transaksi: keranjang dan stok varian dikunci (`lockForUpdate`, urut id supaya
 * tidak deadlock), stok dikurangi sebagai reservasi, pesanan + snapshot barang dibuat, keranjang
 * dikosongkan. Stok kembali lewat OrderStatusService (batal, kedaluwarsa, dana dikembalikan).
 */
final readonly class PlaceOrder
{
    public function __construct(
        private GetCartContents $getContents,
        private GetShippingRates $shippingRates,
        private CartLimits $limits,
        private OrderNotifier $notifier,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, int $addressId, string $rateKey, int $expectedTotal): Order
    {
        if ($user->isAdmin()) {
            throw new LogicException('Akun admin tidak berbelanja lewat toko.');
        }

        $this->throttle($user);

        $address = $user->addresses()->whereKey($addressId)->first();
        if (! $address instanceof Address) {
            throw $this->error('address', __('store.checkout.address_required'));
        }

        $pending = Order::query()->where('user_id', $user->id)->where('status', OrderStatus::PendingPayment->value)->count();
        if ($pending >= max(1, (int) config('checkout.max_pending_orders'))) {
            throw $this->error('checkout', __('store.checkout.too_many_pending', ['max' => (int) config('checkout.max_pending_orders')]));
        }

        $cart = Cart::query()->where('user_id', $user->id)->first();
        $contents = $this->getContents->handle($cart);
        if ($cart === null || $contents->isEmpty()) {
            throw $this->error('checkout', __('store.checkout.cart_empty'));
        }
        if ($contents->hasUnavailable()) {
            throw $this->error('checkout', __('store.checkout.cart_has_unavailable'));
        }

        // Ongkir diambil sebelum transaksi supaya kunci stok tidak ditahan selama menunggu API.
        $destination = ShippingDestination::fromAddress($address);
        try {
            $rate = $this->shippingRates->find($destination, $contents->weight(), $contents->subtotal(), $rateKey);
        } catch (ShippingUnavailable) {
            throw $this->error('rate', __('store.checkout.shipping_unavailable'));
        }
        if ($rate === null) {
            throw $this->error('rate', __('store.checkout.rate_changed'));
        }

        $order = DB::transaction(fn (): Order => $this->create($user, $cart, $address, $rate, $contents->weight(), $expectedTotal));

        // Email "pesanan diterima" lewat antrean, setelah transaksi; gagal kirim tidak membatalkan pesanan.
        $this->notifier->statusChanged($order);

        return $order;
    }

    private function create(User $user, Cart $cart, Address $address, ShippingRate $rate, int $quotedWeight, int $expectedTotal): Order
    {
        // Kunci keranjang dulu: klik ganda / dua tab menunggu di sini, lalu menemukan keranjang kosong.
        Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

        /** @var EloquentCollection<int, CartItem> $items */
        $items = CartItem::query()->where('cart_id', $cart->id)->orderBy('product_variant_id')->get();
        if ($items->isEmpty()) {
            throw $this->error('checkout', __('store.checkout.cart_empty'));
        }

        /** @var EloquentCollection<int, ProductVariant> $variants */
        $variants = ProductVariant::query()
            ->withTrashed()
            ->whereIn('id', $items->pluck('product_variant_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $variants->load(['product', 'color', 'size']);

        $problems = [];
        $subtotal = 0;
        $weight = 0;
        foreach ($items as $item) {
            $variant = $variants->get($item->product_variant_id);
            if ($variant === null || ! $variant->isPurchasable()) {
                $problems[] = __('store.checkout.item_unavailable', ['name' => $variant?->product->name ?? __('store.cart.removed_product')]);

                continue;
            }
            if ($variant->stock < $item->quantity) {
                $problems[] = __('store.checkout.item_stock', [
                    'name' => $variant->product?->name,
                    'variant' => $variant->color->name.' / '.$variant->size->code,
                    'stock' => $variant->stock,
                ]);

                continue;
            }
            if ($item->quantity > $this->limits->maxPerItem()) {
                $problems[] = __('store.cart.max_per_item', ['max' => $this->limits->maxPerItem()]);

                continue;
            }
            $subtotal += $variant->price * $item->quantity;
            $weight += $variant->weight_grams * $item->quantity;
        }

        if ($problems !== []) {
            throw ValidationException::withMessages(['checkout' => $problems]);
        }

        // Keranjang berubah di tab lain sejak ongkir dihitung: tarifnya bisa beda.
        if ($weight !== $quotedWeight) {
            throw $this->error('checkout', __('store.checkout.total_changed'));
        }

        $total = $subtotal + $rate->price;
        if ($total !== $expectedTotal) {
            throw $this->error('checkout', __('store.checkout.total_changed'));
        }

        $order = new Order;
        $order->number = $this->uniqueNumber();
        $order->user_id = $user->id;
        $order->email = $user->email;
        $order->phone = $address->phone;
        $order->status = OrderStatus::PendingPayment;
        $order->subtotal_amount = $subtotal;
        $order->shipping_amount = $rate->price;
        $order->discount_amount = 0;
        $order->total_amount = $total;
        $order->weight_grams = $weight;
        $order->shipping_address = [
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'province' => $address->province,
            'city' => $address->city,
            'district' => $address->district,
            'postal_code' => $address->postal_code,
            'street' => $address->street,
        ];
        $order->shipping_provider = $this->shippingRates->providerName();
        $order->courier_code = $rate->courierCode;
        $order->courier_name = $rate->courierName;
        $order->courier_service = $rate->serviceCode;
        $order->courier_service_name = $rate->serviceName;
        $order->courier_etd = $rate->etd;
        $order->stock_reserved_until = now()->addHours(max(1, (int) config('checkout.reservation_hours')));
        $order->save();

        foreach ($items as $item) {
            /** @var ProductVariant $variant */
            $variant = $variants->get($item->product_variant_id);

            $line = new OrderItem;
            $line->order_id = $order->id;
            $line->product_variant_id = $variant->id;
            $line->product_id = $variant->product_id;
            $line->product_name = (string) $variant->product?->name;
            $line->color_name = $variant->color->name;
            $line->size_code = $variant->size->code;
            $line->sku = $variant->sku;
            $line->unit_price = $variant->price;
            $line->quantity = $item->quantity;
            $line->line_total = $variant->price * $item->quantity;
            $line->weight_grams = $variant->weight_grams;
            $line->save();

            // Reservasi: stok dikurangi sekarang, dikembalikan kalau pesanan batal/kedaluwarsa.
            ProductVariant::withTrashed()->whereKey($variant->id)->decrement('stock', $item->quantity);
        }

        $history = new OrderStatusHistory;
        $history->order_id = $order->id;
        $history->from_status = null;
        $history->to_status = OrderStatus::PendingPayment;
        $history->actor = 'customer:'.$user->id;
        $history->save();

        CartItem::query()->where('cart_id', $cart->id)->delete();

        return $order;
    }

    private function uniqueNumber(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = OrderNumber::generate();
            if (! Order::query()->where('number', $number)->exists()) {
                return $number;
            }
        }

        throw new LogicException('Gagal membuat nomor pesanan unik.');
    }

    private function throttle(User $user): void
    {
        $key = 'place-order:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('checkout.place_per_minute')))) {
            throw $this->error('checkout', __('store.checkout.too_many_attempts', ['seconds' => RateLimiter::availableIn($key)]));
        }
        RateLimiter::hit($key, 60);
    }

    private function error(string $field, string $message): ValidationException
    {
        return ValidationException::withMessages([$field => $message]);
    }
}
