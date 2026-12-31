@php
    use App\Support\Rupiah;
@endphp

<x-container class="py-14 md:py-24">
    <div class="mx-auto w-full max-w-3xl">
        <a href="{{ route('account') }}" wire:navigate class="text-xs font-semibold tracking-[0.14em] text-ink-muted uppercase hover:text-ink">&larr; {{ __('store.order.back') }}</a>
        <x-kicker class="mt-4">{{ __('store.order.list_kicker') }}</x-kicker>
        <h1 class="mt-2.5 text-[clamp(2rem,6vw,3.5rem)]">{{ __('store.order.list_title') }}</h1>

        @if ($orders->isEmpty())
            <div class="mt-8 border border-dashed border-line px-5 py-10 text-center">
                <p class="font-bold">{{ __('store.order.list_empty') }}</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">{{ __('store.order.list_empty_text') }}</p>
                <x-button :href="route('shop')" wire:navigate size="sm" variant="outline" class="mt-5">{{ __('store.account.orders_cta') }}</x-button>
            </div>
        @else
            <ul class="mt-8 divide-y divide-line border-y border-line" data-account-order-list>
                @foreach ($orders as $order)
                    <li wire:key="order-{{ $order->id }}">
                        <a href="{{ route('orders.show', $order) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-3 py-5 hover:text-accent" data-account-order="{{ $order->number }}">
                            <span class="min-w-0">
                                <span class="block font-bold">{{ $order->number }}</span>
                                <span class="mt-0.5 block text-sm text-ink-muted">
                                    {{ $order->created_at->timezone('Asia/Makassar')->translatedFormat('j M Y') }}
                                    · {{ trans_choice('store.order.items_count', $order->items_count, ['count' => $order->items_count]) }}
                                    · {{ Rupiah::format($order->total_amount) }}
                                </span>
                                @if ($order->tracking_number)
                                    <span class="mt-0.5 block text-xs text-ink-muted">{{ __('store.order.tracking_number') }}: {{ $order->trackingCourierName() }} {{ $order->tracking_number }}</span>
                                @endif
                            </span>
                            <x-badge :variant="$order->status->badgeVariant()">{{ $order->status->label() }}</x-badge>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</x-container>
