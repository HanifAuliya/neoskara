{{-- Riwayat pesanan (5 terbaru); semua pesanan di /akun/pesanan. --}}
@php
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Order> $orders */
    use App\Support\Rupiah;
@endphp
<section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-orders" data-account-orders>
    <h2 id="account-orders" class="text-2xl">{{ __('store.account.orders_title') }}</h2>
    @if ($orders->isEmpty())
        <div class="mt-5 border border-dashed border-line px-5 py-8 text-center">
            <p class="font-bold">{{ __('store.account.orders_empty') }}</p>
            <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">{{ __('store.account.orders_empty_text') }}</p>
            <x-button :href="route('shop')" wire:navigate size="sm" variant="outline" class="mt-5">{{ __('store.account.orders_cta') }}</x-button>
        </div>
    @else
        <ul class="mt-5 divide-y divide-line border-y border-line">
            @foreach ($orders as $order)
                <li wire:key="account-order-{{ $order->id }}">
                    <a href="{{ route('orders.show', $order) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-3 py-4 hover:text-accent" data-account-order="{{ $order->number }}">
                        <span class="min-w-0">
                            <span class="block font-bold">{{ $order->number }}</span>
                            <span class="mt-0.5 block text-sm text-ink-muted">{{ $order->created_at->timezone('Asia/Makassar')->translatedFormat('j M Y') }} · {{ Rupiah::format($order->total_amount) }}</span>
                        </span>
                        <x-badge :variant="$order->status->badgeVariant()">{{ $order->status->label() }}</x-badge>
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('account.orders') }}" wire:navigate class="mt-4 inline-block text-xs font-semibold tracking-[0.14em] uppercase underline underline-offset-4 hover:text-accent">{{ __('store.account.orders_all') }} &rarr;</a>
    @endif
</section>
