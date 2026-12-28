@php
    /** @var \App\Support\Checkout\CheckoutSummary $summary */
    use App\Support\Rupiah;
    $contents = $summary->contents;
@endphp

<x-container class="pt-8 pb-16 md:pt-14 md:pb-24">
    <a href="{{ route('cart') }}" wire:navigate class="text-xs font-semibold tracking-[0.14em] text-ink-muted uppercase hover:text-ink">&larr; {{ __('store.checkout.back_to_cart') }}</a>
    <div class="mt-4">
        <x-kicker>{{ __('store.checkout.kicker') }}</x-kicker>
        <h1 class="mt-2.5 text-[clamp(2.5rem,7vw,4.5rem)]">{{ __('store.checkout.title') }}</h1>
    </div>

    <div aria-live="polite" class="mt-6 space-y-2 empty:mt-0">
        @foreach ($notices as $notice)
            <div role="status" wire:key="checkout-notice-{{ md5($notice) }}" class="border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</div>
        @endforeach
        @foreach ($errorsList as $message)
            <div role="alert" wire:key="checkout-error-{{ md5($message) }}" class="border border-accent/60 bg-surface-raised px-4 py-3 text-sm" data-checkout-error>{{ $message }}</div>
        @endforeach
        @if ($contents->hasUnavailable())
            <div role="alert" class="border border-accent/60 bg-surface-raised px-4 py-3 text-sm">
                {{ __('store.checkout.cart_has_unavailable') }}
                <a href="{{ route('cart') }}" wire:navigate class="ml-1 font-semibold underline underline-offset-4">{{ __('store.checkout.back_to_cart') }}</a>
            </div>
        @endif
    </div>

    <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-14">
        <div class="min-w-0 space-y-8">
            {{-- 1. Alamat --}}
            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="checkout-address-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="checkout-address-title" class="text-2xl">{{ __('store.checkout.address_title') }}</h2>
                    @if (! $showAddressForm && $addresses->count() < $max)
                        <button type="button" wire:click="openAddressForm" class="text-xs font-semibold tracking-[0.12em] uppercase underline underline-offset-4 hover:text-accent">{{ __('store.checkout.add_address') }}</button>
                    @endif
                </div>

                @if ($addresses->isNotEmpty())
                    <fieldset class="mt-5">
                        <legend class="sr-only">{{ __('store.checkout.address_title') }}</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($addresses as $option)
                                <label wire:key="checkout-address-{{ $option->id }}" @class(['flex cursor-pointer gap-3 border p-4', 'border-ink' => $option->id === $addressId, 'border-line hover:border-ink-muted' => $option->id !== $addressId])>
                                    <input type="radio" name="address" value="{{ $option->id }}" wire:model.live.number="addressId" class="mt-1 size-4 shrink-0 accent-accent">
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2 font-bold">{{ $option->label }} @if ($option->is_default) <x-badge>{{ __('store.address.default_badge') }}</x-badge> @endif</span>
                                        <span class="mt-1 block text-sm font-semibold">{{ $option->recipient_name }} · {{ $option->phone }}</span>
                                        <span class="mt-1 block text-sm text-ink-muted">{{ $option->summary() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <a href="{{ route('account.addresses') }}" wire:navigate class="mt-4 inline-block text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase underline underline-offset-4 hover:text-ink">{{ __('store.checkout.manage_addresses') }}</a>
                @endif

                @if ($showAddressForm)
                    <div class="mt-6 border-t border-line pt-6" wire:key="checkout-address-form">
                        <h3 class="font-sans text-base font-bold tracking-normal normal-case">{{ __('store.address.new_title') }}</h3>
                        <form wire:submit="saveAddress" class="mt-4 grid gap-5 sm:grid-cols-2" novalidate>
                            @include('livewire.account.partials.address-fields')
                            <div class="flex flex-wrap gap-3 sm:col-span-2">
                                <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="saveAddress">{{ __('store.checkout.save_address') }}</x-button>
                                @if ($addresses->isNotEmpty())
                                    <x-button size="sm" variant="ghost" wire:click="cancelAddressForm">{{ __('store.address.cancel') }}</x-button>
                                @endif
                            </div>
                        </form>
                    </div>
                @endif
            </section>

            {{-- 2. Pengiriman --}}
            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="checkout-shipping-title">
                <h2 id="checkout-shipping-title" class="text-2xl">{{ __('store.checkout.shipping_title') }}</h2>
                @if ($address === null)
                    <p class="mt-4 text-sm text-ink-muted">{{ __('store.checkout.choose_address_first') }}</p>
                @elseif ($summary->shippingError)
                    <p class="mt-4 text-sm text-flame" role="alert" data-shipping-error>{{ $summary->shippingError }}</p>
                @else
                    <fieldset class="mt-5" wire:loading.class="opacity-60" wire:target="addressId">
                        <legend class="sr-only">{{ __('store.checkout.shipping_title') }}</legend>
                        <div class="space-y-3">
                            @foreach ($summary->rates as $rate)
                                <label wire:key="rate-{{ $rate->key() }}" @class(['flex cursor-pointer items-center gap-3 border p-4', 'border-ink' => $rate->key() === $rateKey, 'border-line hover:border-ink-muted' => $rate->key() !== $rateKey]) data-rate="{{ $rate->key() }}">
                                    <input type="radio" name="rate" value="{{ $rate->key() }}" wire:model.live="rateKey" class="size-4 shrink-0 accent-accent">
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-bold">{{ $rate->courierName }} · {{ $rate->serviceName }}</span>
                                        @if ($rate->etd)
                                            <span class="mt-0.5 block text-sm text-ink-muted">{{ __('store.checkout.etd', ['etd' => $rate->etd]) }}</span>
                                        @endif
                                    </span>
                                    <span class="font-bold tabular-nums">{{ Rupiah::format($rate->price) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @if ($summary->destinationLabel)
                        <p class="mt-4 text-sm" data-shipping-destination>{{ __('store.checkout.destination', ['destination' => $summary->destinationLabel]) }}</p>
                    @endif
                    <p class="mt-2 text-sm text-ink-subtle">{{ __('store.checkout.weight_note', ['weight' => number_format(max(1, $contents->weight()) / 1000, 2, ',', '.')]) }}</p>
                @endif
            </section>

            {{-- 3. Barang --}}
            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="checkout-items-title">
                <h2 id="checkout-items-title" class="text-2xl">{{ __('store.checkout.items_title') }}</h2>
                <ul class="mt-5 divide-y divide-line">
                    @foreach ($contents->lines as $line)
                        <li wire:key="checkout-line-{{ $line->itemId }}" class="flex gap-4 py-4" data-checkout-line="{{ $line->variantId }}">
                            <figure @class(['grain relative m-0 aspect-[4/5] w-16 shrink-0 overflow-hidden bg-surface', 'opacity-50' => ! $line->isAvailable()])>
                                @if ($line->image)
                                    <img src="{{ $line->image->url() }}" alt="" loading="lazy" decoding="async" style="object-position: {{ $line->image->focusCss() }}" class="block size-full object-cover">
                                @endif
                            </figure>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold">{{ $line->productName }}</p>
                                <p class="mt-1 text-sm text-ink-muted">{{ $line->colorName }} · {{ $line->sizeCode }} · {{ __('store.checkout.qty', ['qty' => $line->quantity]) }}</p>
                                @unless ($line->isAvailable())
                                    <p class="mt-1 text-sm text-flame">{{ $line->status === \App\Support\Cart\CartLine::SOLD_OUT ? __('store.product.sold_out') : __('store.cart.unavailable_label') }}</p>
                                @endunless
                            </div>
                            <p class="text-sm font-bold tabular-nums">{{ Rupiah::format($line->lineTotal()) }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start" aria-labelledby="checkout-summary-title">
            <div class="border border-line bg-surface-raised p-5 sm:p-7">
                <h2 id="checkout-summary-title" class="text-2xl">{{ __('store.checkout.summary') }}</h2>
                <dl class="mt-5 space-y-3 border-b border-line pb-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('store.cart.subtotal') }}</dt>
                        <dd class="tabular-nums" data-checkout-subtotal>{{ Rupiah::format($summary->subtotal()) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('store.checkout.shipping') }}</dt>
                        <dd class="tabular-nums" data-checkout-shipping>{{ $summary->shipping() === null ? '–' : Rupiah::format($summary->shipping()) }}</dd>
                    </div>
                </dl>
                <dl class="mt-4 flex items-baseline justify-between gap-4">
                    <dt class="font-bold">{{ __('store.checkout.total') }}</dt>
                    <dd class="text-xl font-bold tabular-nums" data-checkout-total>{{ $summary->total() === null ? '–' : Rupiah::format($summary->total()) }}</dd>
                </dl>
                <x-button size="lg" class="mt-6 w-full" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" :disabled="! $summary->canPlace() || $showAddressForm">
                    <span wire:loading.remove wire:target="placeOrder">{{ __('store.checkout.place') }}</span>
                    <span wire:loading wire:target="placeOrder">{{ __('store.checkout.placing') }}</span>
                </x-button>
                <p class="mt-3 text-sm text-ink-subtle">{{ __('store.checkout.place_note', ['hours' => (int) config('checkout.reservation_hours')]) }}</p>
            </div>
        </aside>
    </div>
</x-container>
