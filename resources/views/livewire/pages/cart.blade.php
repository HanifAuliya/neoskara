@php
    /** @var \App\Support\Cart\CartContents $contents */
    use App\Support\Rupiah;
@endphp

<x-container class="pt-8 pb-16 md:pt-14 md:pb-24">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <x-kicker>{{ __('store.cart.kicker') }}</x-kicker>
            <h1 class="mt-2.5 text-[clamp(2.5rem,7vw,4.5rem)]">{{ __('store.cart.title') }}</h1>
        </div>
        @unless ($contents->isEmpty())
            <p class="text-sm text-ink-muted" data-cart-total-count>{{ trans_choice('store.cart.item_count', $contents->count(), ['count' => $contents->count()]) }}</p>
        @endunless
    </div>

    <div aria-live="polite" class="mt-6 space-y-2 empty:mt-0">
        @foreach ($notices as $notice)
            <div role="status" wire:key="cart-notice-{{ md5($notice) }}" class="border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</div>
        @endforeach
        @if ($error)
            <div role="alert" wire:key="cart-error-{{ md5($error) }}" class="border border-accent/60 bg-surface-raised px-4 py-3 text-sm">{{ $error }}</div>
        @endif
    </div>

    @if ($contents->isEmpty())
        <section class="mt-10 border border-line bg-surface-raised px-6 py-14 text-center sm:py-20" aria-labelledby="cart-empty-title">
            <svg class="mx-auto size-12 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 8h14l-1.2 11.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8L5 8Z" /><path d="M9 8V6.5a3 3 0 0 1 6 0V8" />
            </svg>
            <h2 id="cart-empty-title" class="mt-5 text-3xl">{{ __('store.cart.empty_title') }}</h2>
            <p class="mx-auto mt-3 max-w-md text-ink-muted">{{ __('store.cart.empty_text') }}</p>
            <x-button :href="route('shop')" wire:navigate class="mt-8">{{ __('store.cart.empty_cta') }}</x-button>
        </section>
    @else
        <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-14">
            <section class="min-w-0" aria-label="{{ __('store.cart.title') }}">
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($contents->lines as $line)
                        <li wire:key="cart-line-{{ $line->itemId }}" class="flex gap-4 py-5 sm:gap-6" data-cart-line="{{ $line->variantId }}">
                            <div @class(['w-24 shrink-0 sm:w-28', 'opacity-50' => ! $line->isAvailable()])>
                                @if ($line->productSlug)
                                    <a href="{{ route('products.show', $line->productSlug) }}" wire:navigate class="block" tabindex="-1" aria-hidden="true">
                                @endif
                                <figure class="grain relative m-0 aspect-[4/5] overflow-hidden bg-surface-raised">
                                    @if ($line->image)
                                        <img src="{{ $line->image->url() }}" alt="{{ $line->image->alt }}" loading="lazy" decoding="async" style="object-position: {{ $line->image->focusCss() }}" class="block size-full object-cover">
                                    @endif
                                </figure>
                                @if ($line->productSlug)
                                    </a>
                                @endif
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:justify-between">
                                <div class="min-w-0">
                                    <h2 class="font-sans text-base font-bold tracking-normal normal-case">
                                        @if ($line->productSlug)
                                            <a href="{{ route('products.show', $line->productSlug) }}" wire:navigate class="hover:text-accent">{{ $line->productName }}</a>
                                        @else
                                            {{ $line->productName }}
                                        @endif
                                    </h2>
                                    <p class="mt-1 text-sm text-ink-muted">
                                        {{ __('store.product.color') }}: {{ $line->colorName }}
                                        <span aria-hidden="true" class="mx-1">·</span>
                                        {{ __('store.product.size') }}: {{ $line->sizeCode }}
                                    </p>
                                    <p class="mt-1.5 text-sm">
                                        <span class="sr-only">{{ __('store.cart.unit_price') }}:</span>
                                        <x-price :amount="$line->unitPrice" :compare-at="$line->compareAtPrice" />
                                    </p>

                                    @if ($line->status === \App\Support\Cart\CartLine::SOLD_OUT)
                                        <p class="mt-2 text-sm text-flame"><x-badge variant="light">{{ __('store.product.sold_out') }}</x-badge> {{ __('store.cart.sold_out_note') }}</p>
                                    @elseif ($line->status === \App\Support\Cart\CartLine::UNAVAILABLE)
                                        <p class="mt-2 text-sm text-flame"><x-badge variant="light">{{ __('store.cart.unavailable_label') }}</x-badge> {{ __('store.cart.unavailable_note') }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:flex-col sm:flex-nowrap sm:items-end sm:justify-start">
                                    @if ($line->isAvailable())
                                        <div class="flex h-11 items-center rounded-(--radius-field) border border-line" role="group" aria-label="{{ __('store.cart.quantity') }}">
                                            <button
                                                type="button"
                                                wire:click="updateQuantity({{ $line->itemId }}, {{ $line->quantity - 1 }})"
                                                @disabled($line->quantity <= 1)
                                                class="grid h-full w-10 place-items-center text-lg disabled:text-ink-subtle"
                                                aria-label="{{ __('store.cart.decrease', ['name' => $line->productName]) }}"
                                            >&minus;</button>
                                            <span class="w-9 text-center text-sm font-bold tabular-nums" aria-live="polite">
                                                <span class="sr-only">{{ __('store.cart.quantity') }}:</span>{{ $line->quantity }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="updateQuantity({{ $line->itemId }}, {{ $line->quantity + 1 }})"
                                                @disabled($line->quantity >= $line->maxQuantity)
                                                class="grid h-full w-10 place-items-center text-lg disabled:text-ink-subtle"
                                                aria-label="{{ __('store.cart.increase', ['name' => $line->productName]) }}"
                                            >+</button>
                                        </div>
                                        @if ($line->quantity >= $line->maxQuantity)
                                            <p class="text-xs text-ink-subtle sm:-mt-1">{{ __('store.cart.max_note', ['max' => $line->maxQuantity]) }}</p>
                                        @endif
                                        <p class="ml-auto text-sm font-bold tabular-nums sm:ml-0"><span class="sr-only">{{ __('store.cart.line_total') }}:</span>{{ Rupiah::format($line->lineTotal()) }}</p>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="remove({{ $line->itemId }})"
                                        class="text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase underline underline-offset-4 hover:text-ink"
                                        aria-label="{{ __('store.cart.remove_item', ['name' => $line->productName]) }}"
                                    >{{ __('store.cart.remove') }}</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('shop') }}" wire:navigate class="mt-6 inline-block text-xs font-semibold tracking-[0.14em] uppercase underline underline-offset-4 hover:text-accent">&larr; {{ __('store.cart.continue') }}</a>
            </section>

            <aside class="lg:sticky lg:top-24 lg:self-start" aria-labelledby="cart-summary-title">
                <div class="border border-line bg-surface-raised p-5 sm:p-7">
                    <h2 id="cart-summary-title" class="text-2xl">{{ __('store.cart.summary') }}</h2>
                    <dl class="mt-5 flex items-baseline justify-between gap-4 border-b border-line pb-4">
                        <dt class="text-sm text-ink-muted">{{ __('store.cart.subtotal') }}</dt>
                        <dd class="text-xl font-bold tabular-nums" data-cart-subtotal>{{ Rupiah::format($contents->subtotal()) }}</dd>
                    </dl>
                    <p class="mt-4 text-sm text-ink-muted">{{ __('store.cart.shipping_note') }}</p>
                    @if ($contents->hasUnavailable())
                        <x-button size="lg" class="mt-6 w-full" disabled>{{ __('store.cart.checkout') }}</x-button>
                        <p class="mt-3 text-sm text-ink-subtle">{{ __('store.cart.checkout_blocked') }}</p>
                    @else
                        <x-button :href="route('checkout')" wire:navigate size="lg" class="mt-6 w-full" data-checkout-link>{{ __('store.cart.checkout') }}</x-button>
                        @guest
                            <p class="mt-3 text-sm text-ink-subtle">{{ __('store.cart.checkout_login_note') }}</p>
                        @endguest
                    @endif
                </div>
            </aside>
        </div>
    @endif
</x-container>
