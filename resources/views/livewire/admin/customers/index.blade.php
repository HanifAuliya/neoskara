<div>
    <x-admin.page-header :title="__('admin.customers.title')">
        <p class="text-sm text-ink-muted">{{ trans_choice('admin.customers.total', $total, ['count' => $total]) }}</p>
    </x-admin.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-[1fr_auto_auto]">
        <div>
            <label for="customer-search" class="sr-only">{{ __('admin.customers.search') }}</label>
            <input id="customer-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin.customers.search') }}" class="form-input">
        </div>
        <div>
            <label for="customer-verified" class="sr-only">{{ __('admin.customers.filter_verified') }}</label>
            <select id="customer-verified" wire:model.live="verified" class="form-input">
                <option value="">{{ __('admin.customers.filter_verified') }}: {{ __('admin.all') }}</option>
                <option value="verified">{{ __('admin.customers.verified') }}</option>
                <option value="unverified">{{ __('admin.customers.unverified') }}</option>
            </select>
        </div>
        <div>
            <label for="customer-consent" class="sr-only">{{ __('admin.customers.filter_consent') }}</label>
            <select id="customer-consent" wire:model.live="consent" class="form-input">
                <option value="">{{ __('admin.customers.filter_consent') }}: {{ __('admin.all') }}</option>
                <option value="yes">{{ __('admin.customers.consent_yes') }}</option>
                <option value="no">{{ __('admin.customers.consent_no') }}</option>
            </select>
        </div>
    </div>

    <div class="admin-card relative overflow-x-auto p-0 sm:p-0" wire:loading.class="opacity-60">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                <tr class="border-b border-line">
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.customers.name') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.customers.filter_verified') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.customers.filter_consent') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.customers.registered') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}" class="border-b border-line/60 last:border-0">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.customers.show', $customer->id) }}" class="font-semibold hover:text-flame">{{ $customer->name }}</a>
                            <p class="text-xs text-ink-subtle">{{ $customer->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($customer->hasVerifiedEmail())
                                <x-badge variant="accent">{{ __('admin.customers.verified') }}</x-badge>
                            @else
                                <x-badge variant="outline">{{ __('admin.customers.unverified') }}</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($customer->subscriber)
                                <x-badge :variant="$customer->subscriber->status->badgeVariant()">{{ $customer->subscriber->status->label() }}</x-badge>
                            @else
                                <span class="text-ink-subtle">{{ __('admin.none') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-muted">{{ $customer->created_at->translatedFormat('j M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-ink-muted">{{ __('admin.customers.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $customers->links() }}</div>
</div>
