@php
    /** @var \App\Models\Order $order */
    use App\Enums\OrderStatus;
    use App\Support\Rupiah;
    $address = $order->shipping_address;
    $wita = fn ($date) => $date?->timezone('Asia/Makassar')->translatedFormat('j M Y, H.i').' WITA';
@endphp

<div>
    <x-admin.page-header :title="$order->number" :back="route('admin.orders.index')">
        <x-badge :variant="$order->status->badgeVariant()" data-admin-order-status>{{ $order->status->label() }}</x-badge>
    </x-admin.page-header>

    <div aria-live="polite">
        @if ($notice)
            <p role="status" wire:key="notice-{{ md5($notice) }}" class="mb-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</p>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="space-y-6">
            <section class="admin-card" aria-labelledby="order-items">
                <h2 id="order-items" class="admin-heading mb-4">{{ __('admin.orders.items') }}</h2>
                <table class="w-full text-left text-sm">
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr class="border-b border-line/60" wire:key="item-{{ $item->id }}">
                                <td class="py-3 pr-4">
                                    <p class="font-semibold">{{ $item->product_name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $item->color_name }} · {{ $item->size_code }} · SKU {{ $item->sku }}</p>
                                </td>
                                <td class="py-3 pr-4 text-right tabular-nums whitespace-nowrap">{{ $item->quantity }} × {{ Rupiah::format($item->unit_price) }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums whitespace-nowrap">{{ Rupiah::format($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('admin.orders.subtotal') }}</dt><dd class="tabular-nums">{{ Rupiah::format($order->subtotal_amount) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('admin.orders.shipping') }} ({{ $order->courier_name }} {{ $order->courier_service_name }})</dt><dd class="tabular-nums">{{ Rupiah::format($order->shipping_amount) }}</dd></div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ __('admin.orders.discount') }}</dt><dd class="tabular-nums">-{{ Rupiah::format($order->discount_amount) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 border-t border-line pt-2 text-base font-bold"><dt>{{ __('admin.orders.grand_total') }}</dt><dd class="tabular-nums">{{ Rupiah::format($order->total_amount) }}</dd></div>
                    <div class="flex justify-between gap-4 text-xs text-ink-subtle"><dt>{{ __('admin.orders.weight') }}</dt><dd>{{ number_format($order->weight_grams, 0, ',', '.') }} g</dd></div>
                </dl>
            </section>

            <section class="admin-card" aria-labelledby="order-shipping">
                <h2 id="order-shipping" class="admin-heading mb-4">{{ __('admin.orders.address') }}</h2>
                <p class="text-sm font-semibold">{{ $address['recipient_name'] }} · {{ $address['phone'] }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $order->addressSummary() }}</p>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="grid gap-1 sm:grid-cols-[12rem_1fr]"><dt class="text-ink-muted">{{ __('admin.orders.courier') }}</dt><dd>{{ $order->courier_name }} · {{ $order->courier_service_name }} @if ($order->courier_etd) ({{ $order->courier_etd }}) @endif · {{ Rupiah::format($order->shipping_amount) }}</dd></div>
                    @if ($order->tracking_number)
                        <div class="grid gap-1 sm:grid-cols-[12rem_1fr]">
                            <dt class="text-ink-muted">{{ __('admin.orders.tracking') }}</dt>
                            <dd data-admin-tracking>
                                {{ $order->trackingCourierName() }} · <span class="font-mono">{{ $order->tracking_number }}</span>
                                @if ($order->trackingUrl())
                                    · <a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener noreferrer" class="text-flame underline">{{ __('admin.orders.track') }} ↗</a>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="admin-card" aria-labelledby="order-history">
                <h2 id="order-history" class="admin-heading mb-4">{{ __('admin.orders.history') }}</h2>
                @if ($order->histories->isEmpty())
                    <p class="text-sm text-ink-muted">{{ __('admin.orders.history_empty') }}</p>
                @else
                    <ol class="space-y-4 border-l border-line pl-5 text-sm">
                        @foreach ($order->histories->reverse() as $history)
                            <li wire:key="history-{{ $history->id }}" class="relative">
                                <span class="absolute top-1.5 -left-[1.6rem] size-2.5 bg-accent" aria-hidden="true"></span>
                                <p class="font-semibold">
                                    @if ($history->from_status) {{ $history->from_status->label() }} → @endif{{ $history->to_status->label() }}
                                </p>
                                <p class="text-xs text-ink-muted">{{ $wita($history->created_at) }} · {{ $history->actorLabel($adminNames) }}</p>
                                @if ($history->reason)
                                    <p class="mt-1 text-ink-muted">{{ $history->reason }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <section class="admin-card" aria-labelledby="order-change">
                <h2 id="order-change" class="admin-heading mb-4">{{ __('admin.orders.change_status') }}</h2>
                @if ($nextStatuses === [])
                    <p class="text-sm text-ink-muted">{{ __('admin.orders.no_next_status') }}</p>
                @else
                    <form wire:submit="save" wire:confirm="{{ __('admin.orders.confirm') }}" class="space-y-4">
                        <div>
                            <label for="order-next-status" class="form-label">{{ __('admin.orders.next_status') }}</label>
                            <select id="order-next-status" wire:model.live="status" class="form-input" aria-describedby="status-error">
                                <option value="">{{ __('admin.orders.choose_status') }}</option>
                                @foreach ($nextStatuses as $next)
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </select>
                            <x-admin.field-error for="status" />
                            @if ($status === OrderStatus::Paid->value)
                                <p class="form-help">{{ __('admin.orders.paid_manual_help') }}</p>
                            @elseif (in_array($status, [OrderStatus::Cancelled->value, OrderStatus::Refunded->value], true))
                                <p class="form-help">{{ __('admin.orders.restock_help') }}</p>
                            @endif
                        </div>

                        @if ($status === OrderStatus::Shipped->value)
                            <div>
                                <label for="order-tracking-courier" class="form-label">{{ __('admin.orders.tracking_courier') }}</label>
                                <select id="order-tracking-courier" wire:model="tracking_courier" class="form-input" required>
                                    <option value="">{{ __('admin.orders.choose_status') }}</option>
                                    @foreach ($couriers as $code => $name)
                                        <option value="{{ $code }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-admin.field-error for="tracking_courier" />
                            </div>
                            <div>
                                <label for="order-tracking-number" class="form-label">{{ __('admin.orders.tracking_number') }}</label>
                                <input id="order-tracking-number" type="text" wire:model="tracking_number" class="form-input font-mono uppercase" maxlength="40" autocomplete="off" required>
                                <p class="form-help">{{ __('admin.orders.tracking_help') }}</p>
                                <x-admin.field-error for="tracking_number" />
                            </div>
                        @endif

                        <div>
                            <label for="order-note" class="form-label">{{ __('admin.orders.note') }}</label>
                            <textarea id="order-note" wire:model="note" rows="3" maxlength="255" class="form-input"></textarea>
                            <p class="form-help">{{ __('admin.orders.note_help') }}</p>
                            <x-admin.field-error for="note" />
                        </div>

                        <x-button type="submit" size="sm" wire:loading.attr="disabled">{{ __('admin.orders.save_status') }}</x-button>
                    </form>
                @endif
            </section>

            <section class="admin-card" aria-labelledby="order-meta">
                <h2 id="order-meta" class="admin-heading mb-4">{{ __('admin.orders.contact') }}</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-ink-muted">{{ __('admin.orders.customer') }}</dt>
                        <dd>
                            @if ($order->user)
                                <a href="{{ route('admin.customers.show', $order->user->id) }}" class="font-semibold hover:text-flame">{{ $order->user->name }}</a>
                            @else
                                {{ __('admin.orders.deleted_customer') }}
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-ink-muted">Email</dt><dd class="break-all">{{ $order->email }}</dd></div>
                    <div><dt class="text-ink-muted">HP</dt><dd>{{ $order->phone }}</dd></div>
                    <div><dt class="text-ink-muted">{{ __('admin.orders.placed_at') }}</dt><dd>{{ $wita($order->created_at) }}</dd></div>
                    @if ($order->status->holdsReservation() && $order->stock_reserved_until)
                        <div><dt class="text-ink-muted">{{ __('admin.orders.reserved_until') }}</dt><dd>{{ $wita($order->stock_reserved_until) }}</dd></div>
                    @endif
                </dl>
            </section>
        </div>
    </div>
</div>
