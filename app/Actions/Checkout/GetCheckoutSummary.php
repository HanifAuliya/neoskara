<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Cart\GetCartContents;
use App\Models\Address;
use App\Models\Cart;
use App\Shipping\ShippingDestination;
use App\Shipping\ShippingUnavailable;
use App\Support\Checkout\CheckoutSummary;

/** Ringkasan checkout untuk ditampilkan (read-only). Pesanan dibuat oleh PlaceOrder, yang menghitung ulang semuanya. */
final readonly class GetCheckoutSummary
{
    public function __construct(private GetCartContents $getContents, private GetShippingRates $shippingRates) {}

    public function handle(?Cart $cart, ?Address $address, ?string $rateKey): CheckoutSummary
    {
        $contents = $this->getContents->handle($cart);
        if ($address === null || $contents->isEmpty()) {
            return new CheckoutSummary($contents, [], null, null);
        }

        try {
            $quote = $this->shippingRates->handle(ShippingDestination::fromAddress($address), $contents->weight(), $contents->subtotal());
        } catch (ShippingUnavailable) {
            return new CheckoutSummary($contents, [], null, __('store.checkout.shipping_unavailable'));
        }

        $rates = $quote->rates;
        if ($rates === []) {
            return new CheckoutSummary($contents, [], null, __('store.checkout.no_rates'));
        }

        $selected = null;
        foreach ($rates as $rate) {
            if ($rate->key() === $rateKey) {
                $selected = $rate;
            }
        }

        return new CheckoutSummary($contents, $rates, $selected, null, $quote->destinationLabel);
    }
}
