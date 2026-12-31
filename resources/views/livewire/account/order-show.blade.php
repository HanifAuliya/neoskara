@php
    /** @var \App\Models\Order $order */
    use App\Support\Rupiah;
    $address = $order->shipping_address;
@endphp

<x-container class="py-14 md:py-24">
    <div class="mx-auto w-full max-w-3xl">
        <a href="{{ route('account') }}" wire:navigate class="text-xs font-semibold tracking-[0.14em] text-ink-muted uppercase hover:text-ink">&larr; {{ __('store.order.back') }}</a>
        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <x-kicker>{{ __('store.order.kicker') }}</x-kicker>
                <h1 class="mt-2.5 text-[clamp(2rem,6vw,3.5rem)]" data-order-number>{{ $order->number }}</h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('store.order.placed_at', ['date' => $order->created_at->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i')]) }}</p>
            </div>
            <x-badge :variant="$order->status->badgeVariant()" data-order-status>{{ $order->status->label() }}</x-badge>
        </div>

        <div aria-live="polite">
            @if ($notice)
                <div role="status" wire:key="order-notice-{{ md5($notice) }}" class="mt-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</div>
            @endif
            @if ($error)
                <div role="alert" wire:key="order-error-{{ md5($error) }}" class="mt-6 border border-accent/60 bg-surface-raised px-4 py-3 text-sm">{{ $error }}</div>
            @endif
        </div>

        @if ($order->status->holdsReservation())
            <section class="mt-8 border border-ink bg-surface-raised p-5 sm:p-7" aria-labelledby="order-payment-title">
                <h2 id="order-payment-title" class="text-2xl">{{ __('store.order.payment_title') }}</h2>
                <p class="mt-3 text-sm">{{ __('store.order.pay_before', ['date' => $order->stock_reserved_until?->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i')]) }}</p>
                {{-- Tahap 6: tombol Bayar (Snap Midtrans) di sini. --}}
                <p class="mt-3 text-sm text-ink-muted">{{ __('store.order.payment_soon') }}</p>
                <button type="button" wire:click="cancel" wire:confirm="{{ __('store.order.cancel_confirm') }}" class="mt-5 text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase underline underline-offset-4 hover:text-ink">{{ __('store.order.cancel') }}</button>
            </section>
        @endif

        @if ($order->tracking_number)
            <section class="mt-8 border border-ink bg-surface-raised p-5 sm:p-7" aria-labelledby="order-tracking-title" data-order-tracking>
                <h2 id="order-tracking-title" class="text-2xl">{{ __('store.order.tracking_title') }}</h2>
                @if ($order->shipped_at)
                    <p class="mt-2 text-sm text-ink-muted">{{ __('store.order.shipped_at', ['date' => $order->shipped_at->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i')]) }}</p>
                @endif
                <p class="mt-4 text-sm">{{ __('store.order.tracking_number') }}: <span class="font-bold">{{ $order->trackingCourierName() }}</span> · <span class="font-mono font-bold tracking-wider">{{ $order->tracking_number }}</span></p>
                @if ($order->trackingUrl())
                    <x-button :href="$order->trackingUrl()" target="_blank" rel="noopener noreferrer" size="sm" class="mt-5">{{ __('store.order.track') }} &nearr;</x-button>
                @endif
            </section>
        @endif

        <section class="mt-8 border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="order-items-title">
            <h2 id="order-items-title" class="text-2xl">{{ __('store.order.items_title') }}</h2>
            <ul class="mt-5 divide-y divide-line">
                @foreach ($order->items as $item)
                    <li wire:key="order-item-{{ $item->id }}" class="flex justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="font-bold">{{ $item->product_name }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ $item->color_name }} · {{ $item->size_code }} · {{ $item->quantity }} × {{ Rupiah::format($item->unit_price) }}</p>
                        </div>
                        <p class="text-sm font-bold tabular-nums">{{ Rupiah::format($item->line_total) }}</p>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('store.cart.subtotal') }}</dt><dd class="tabular-nums">{{ Rupiah::format($order->subtotal_amount) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('store.checkout.shipping') }} ({{ $order->courier_name }} {{ $order->courier_service_name }})</dt><dd class="tabular-nums">{{ Rupiah::format($order->shipping_amount) }}</dd></div>
                @if ($order->discount_amount > 0)
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('store.order.discount') }}</dt><dd class="tabular-nums">-{{ Rupiah::format($order->discount_amount) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 pt-2 text-base font-bold"><dt>{{ __('store.checkout.total') }}</dt><dd class="tabular-nums" data-order-total>{{ Rupiah::format($order->total_amount) }}</dd></div>
            </dl>
        </section>

        <section class="mt-8 border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="order-address-title">
            <h2 id="order-address-title" class="text-2xl">{{ __('store.order.address_title') }}</h2>
            <p class="mt-4 text-sm font-semibold">{{ $address['recipient_name'] }} · {{ $address['phone'] }}</p>
            <p class="mt-1 text-sm text-ink-muted">{{ $order->addressSummary() }}</p>
            <p class="mt-4 text-sm">{{ $order->courier_name }} · {{ $order->courier_service_name }} @if ($order->courier_etd) <span class="text-ink-muted">({{ $order->courier_etd }})</span> @endif</p>
        </section>

        <section class="mt-8 border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="order-history-title" data-order-history>
            <h2 id="order-history-title" class="text-2xl">{{ __('store.order.history_title') }}</h2>
            <ol class="mt-5 space-y-4 border-l border-line pl-5 text-sm">
                @foreach ($order->histories->reverse() as $history)
                    <li wire:key="order-history-{{ $history->id }}" class="relative">
                        <span class="absolute top-1.5 -left-[1.6rem] size-2.5 bg-accent" aria-hidden="true"></span>
                        <p class="font-bold">{{ $history->to_status->label() }}</p>
                        <p class="text-xs text-ink-muted">{{ __('store.order.history_at', ['date' => $history->created_at->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i')]) }}</p>
                        @if ($history->reason)
                            <p class="mt-1 text-ink-muted">{{ $history->reason }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-container>
