@php
    use App\Support\Rupiah;
@endphp

<div>
    <x-admin.page-header :title="__('admin.orders.title')">
        <p class="text-sm text-ink-muted">{{ trans_choice('admin.orders.total', $total, ['count' => $total]) }}</p>
    </x-admin.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-[1fr_auto]">
        <div>
            <label for="order-search" class="sr-only">{{ __('admin.orders.search') }}</label>
            <input id="order-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin.orders.search') }}" class="form-input">
        </div>
        <div>
            <label for="order-status" class="sr-only">{{ __('admin.orders.filter_status') }}</label>
            <select id="order-status" wire:model.live="status" class="form-input">
                <option value="">{{ __('admin.orders.filter_status') }}: {{ __('admin.all') }}</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="admin-card relative overflow-x-auto p-0 sm:p-0" wire:loading.class="opacity-60">
        <table class="w-full min-w-[46rem] text-left text-sm">
            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                <tr class="border-b border-line">
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.orders.number') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.orders.customer') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.orders.date') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.orders.status') }}</th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('admin.orders.amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="order-{{ $order->id }}" class="border-b border-line/60 last:border-0" data-admin-order="{{ $order->number }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold hover:text-flame">{{ $order->number }}</a>
                            <p class="text-xs text-ink-subtle">{{ trans_choice('store.order.items_count', $order->items_count, ['count' => $order->items_count]) }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $order->user?->name ?? $order->shipping_address['recipient_name'] }}</p>
                            <p class="text-xs text-ink-subtle">{{ $order->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-ink-muted">{{ $order->created_at->timezone('Asia/Makassar')->translatedFormat('j M Y, H.i') }}</td>
                        <td class="px-4 py-3"><x-badge :variant="$order->status->badgeVariant()">{{ $order->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ Rupiah::format($order->total_amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-ink-muted">{{ __('admin.orders.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>

    <section class="admin-card mt-10 max-w-2xl" aria-labelledby="order-emails">
        <h2 id="order-emails" class="admin-heading">{{ __('admin.orders.emails_title') }}</h2>
        <p class="form-help mt-2">{{ __('admin.orders.emails_help') }}</p>
        <form wire:submit="saveEmails" class="mt-4 space-y-3">
            @foreach ($emailTypes as $type)
                <label class="flex items-center gap-3 text-sm" wire:key="email-{{ $type->value }}">
                    <input type="checkbox" wire:model="emails.{{ $type->value }}" class="accent-accent">
                    {{ $type->label() }}
                </label>
            @endforeach
            <div class="flex flex-wrap items-center gap-4 pt-2">
                <x-button type="submit" size="sm">{{ __('admin.orders.emails_save') }}</x-button>
                @if ($notice)
                    <p role="status" class="text-sm text-ink-muted">{{ $notice }}</p>
                @endif
            </div>
        </form>
    </section>
</div>
