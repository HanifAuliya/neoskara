@php
    $subscriber = $customer->subscriber;
    $rows = [
        __('admin.customers.email') => $customer->email,
        __('admin.customers.email_verified_at') => $customer->email_verified_at?->translatedFormat('j M Y, H:i') ?? __('admin.customers.not_verified'),
        __('admin.customers.registered') => $customer->created_at->translatedFormat('j M Y, H:i'),
        __('admin.customers.consent_at') => $customer->marketing_consent_at?->translatedFormat('j M Y, H:i') ?? __('admin.none'),
        __('admin.customers.consent_ip') => $customer->marketing_consent_ip ?? __('admin.none'),
    ];
@endphp

<div>
    <x-admin.page-header :title="$customer->name" :back="route('admin.customers.index')" />

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="admin-card" aria-labelledby="customer-detail">
            <h2 id="customer-detail" class="admin-heading mb-5">{{ __('admin.customers.detail') }}</h2>
            <dl class="divide-y divide-line/60 text-sm">
                @foreach ($rows as $label => $value)
                    <div class="grid gap-1 py-3 sm:grid-cols-[14rem_1fr]">
                        <dt class="text-ink-muted">{{ $label }}</dt>
                        <dd class="break-all">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="admin-card xl:col-start-1" aria-labelledby="customer-orders">
            <h2 id="customer-orders" class="admin-heading mb-4">{{ __('admin.customers.orders') }}</h2>
            @if ($orders->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('admin.customers.no_orders') }}</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="text-ink-muted">
                        <tr>
                            <th class="py-2 pr-4 font-normal">{{ __('admin.customers.order_number') }}</th>
                            <th class="py-2 pr-4 font-normal">{{ __('admin.customers.order_date') }}</th>
                            <th class="py-2 pr-4 font-normal">{{ __('admin.customers.order_status') }}</th>
                            <th class="py-2 text-right font-normal">{{ __('admin.customers.order_total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-t border-line/60" wire:key="order-{{ $order->id }}">
                                <td class="py-2 pr-4 font-semibold"><a href="{{ route('admin.orders.show', $order) }}" class="hover:text-flame">{{ $order->number }}</a></td>
                                <td class="py-2 pr-4">{{ $order->created_at->translatedFormat('j M Y, H:i') }}</td>
                                <td class="py-2 pr-4"><x-badge :variant="$order->status->badgeVariant()">{{ $order->status->label() }}</x-badge></td>
                                <td class="py-2 text-right tabular-nums">{{ \App\Support\Rupiah::format($order->total_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        {{-- Alamat & keranjang hanya dibaca; admin tidak mengubah data pelanggan dari CMS. --}}
        <section class="admin-card xl:col-start-1" aria-labelledby="customer-addresses">
            <h2 id="customer-addresses" class="admin-heading mb-4">{{ __('admin.customers.addresses') }}</h2>
            @if ($addresses->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('admin.customers.no_addresses') }}</p>
            @else
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($addresses as $address)
                        <li class="border border-line p-4 text-sm" wire:key="address-{{ $address->id }}">
                            <p class="flex items-center gap-2 font-semibold">
                                {{ $address->label }}
                                @if ($address->is_default) <x-badge>{{ __('admin.customers.default_address') }}</x-badge> @endif
                            </p>
                            <p class="mt-2">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="mt-1 text-ink-muted">{{ $address->summary() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="admin-card xl:col-start-1" aria-labelledby="customer-cart">
            <h2 id="customer-cart" class="admin-heading mb-4">{{ __('admin.customers.cart') }}</h2>
            @if ($cartContents->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('admin.customers.cart_empty') }}</p>
            @else
                <table class="w-full text-left text-sm">
                    <tbody>
                        @foreach ($cartContents->lines as $line)
                            <tr class="border-b border-line/60 last:border-0" wire:key="cart-line-{{ $line->itemId }}">
                                <td class="py-2 pr-4">
                                    <span class="font-semibold">{{ $line->productName }}</span>
                                    <span class="text-ink-muted">· {{ $line->colorName }} / {{ $line->sizeCode }}</span>
                                    @if ($line->status === \App\Support\Cart\CartLine::UNAVAILABLE)
                                        <span class="text-flame">({{ __('admin.customers.cart_unavailable') }})</span>
                                    @elseif ($line->status === \App\Support\Cart\CartLine::SOLD_OUT)
                                        <span class="text-flame">({{ __('admin.customers.cart_sold_out') }})</span>
                                    @elseif ($line->exceedsLimit())
                                        <span class="text-flame">({{ __('admin.customers.cart_exceeds') }})</span>
                                    @endif
                                </td>
                                <td class="py-2 pr-4 text-right tabular-nums">× {{ $line->quantity }}</td>
                                <td class="py-2 text-right tabular-nums">{{ \App\Support\Rupiah::format($line->lineTotal()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-4 flex justify-between text-sm"><span class="text-ink-muted">{{ __('admin.customers.cart_subtotal') }}</span><span class="font-bold tabular-nums">{{ \App\Support\Rupiah::format($cartContents->subtotal()) }}</span></p>
                @if ($cart)
                    <p class="form-help">{{ __('admin.customers.cart_updated', ['time' => $cart->updated_at->translatedFormat('j M Y, H:i')]) }}</p>
                @endif
            @endif
        </section>

        <section class="admin-card space-y-4" aria-labelledby="customer-subscriber">
            <h2 id="customer-subscriber" class="admin-heading">{{ __('admin.customers.subscriber_status') }}</h2>
            @if ($subscriber)
                <x-badge :variant="$subscriber->status->badgeVariant()">{{ $subscriber->status->label() }}</x-badge>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-ink-muted">{{ __('admin.subscribers.source_label') }}</dt><dd>{{ $subscriber->source->label() }}</dd></div>
                    @if ($subscriber->confirmed_at)
                        <div><dt class="text-ink-muted">{{ __('admin.subscribers.status.subscribed') }}</dt><dd>{{ $subscriber->confirmed_at->translatedFormat('j M Y, H:i') }}</dd></div>
                    @endif
                    @if ($subscriber->unsubscribed_at)
                        <div><dt class="text-ink-muted">{{ __('admin.subscribers.status.unsubscribed') }}</dt><dd>{{ $subscriber->unsubscribed_at->translatedFormat('j M Y, H:i') }}</dd></div>
                    @endif
                </dl>
                <x-button size="sm" variant="outline" :href="route('admin.subscribers.index', ['q' => $subscriber->email])">{{ __('admin.customers.view_subscriber') }}</x-button>
            @else
                <p class="text-sm text-ink-muted">{{ __('admin.customers.no_subscriber') }}</p>
            @endif
        </section>
    </div>
</div>
