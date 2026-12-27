<div>
    <x-admin.page-header :title="__('admin.subscribers.title')">
        <x-button size="sm" variant="outline" :href="$exportUrl">{{ __('admin.subscribers.export') }}</x-button>
    </x-admin.page-header>

    <div class="mb-6 flex flex-wrap gap-3 text-sm">
        @foreach ($statuses as $statusOption)
            <span class="border border-line bg-surface-raised px-3 py-2">
                {{ $statusOption->label() }}: <strong>{{ (int) ($counts[$statusOption->value] ?? 0) }}</strong>
            </span>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_auto]">
                <div>
                    <label for="subscriber-search" class="sr-only">{{ __('admin.subscribers.search') }}</label>
                    <input id="subscriber-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin.subscribers.search') }}" class="form-input">
                </div>
                <div>
                    <label for="subscriber-status" class="sr-only">{{ __('admin.subscribers.filter_status') }}</label>
                    <select id="subscriber-status" wire:model.live="status" class="form-input">
                        <option value="">{{ __('admin.subscribers.filter_status') }}: {{ __('admin.all') }}</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="form-help mb-4">{{ __('admin.subscribers.export_help') }}</p>

            <div class="admin-card relative overflow-x-auto p-0 sm:p-0" wire:loading.class="opacity-60">
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                        <tr class="border-b border-line">
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.subscribers.email') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.subscribers.filter_status') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.subscribers.source_label') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.subscribers.joined') }}</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscribers as $subscriber)
                            <tr wire:key="subscriber-{{ $subscriber->id }}" class="border-b border-line/60 last:border-0">
                                <td class="px-4 py-3">
                                    <span class="font-semibold break-all">{{ $subscriber->email }}</span>
                                    @if ($subscriber->name)
                                        <p class="text-xs text-ink-subtle">{{ $subscriber->name }}</p>
                                    @endif
                                    @if ($subscriber->user_id)
                                        <a href="{{ route('admin.customers.show', $subscriber->user_id) }}" class="text-xs text-ink-muted hover:text-flame">{{ __('admin.subscribers.linked_account') }} →</a>
                                    @endif
                                </td>
                                <td class="px-4 py-3"><x-badge :variant="$subscriber->status->badgeVariant()">{{ $subscriber->status->label() }}</x-badge></td>
                                <td class="px-4 py-3 text-ink-muted">{{ $subscriber->source->label() }}</td>
                                <td class="px-4 py-3 text-ink-muted">{{ $subscriber->created_at->translatedFormat('j M Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($subscriber->status !== \App\Enums\SubscriberStatus::Unsubscribed)
                                        <x-button size="sm" variant="ghost" class="text-flame" wire:click="unsubscribe({{ $subscriber->id }})" wire:confirm="{{ __('admin.subscribers.confirm_unsubscribe', ['email' => $subscriber->email]) }}">{{ __('admin.subscribers.unsubscribe') }}</x-button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-ink-muted">{{ __('admin.subscribers.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">{{ $subscribers->links() }}</div>
        </div>

        <aside>
            <section class="admin-card space-y-4" aria-labelledby="subscriber-add">
                <h2 id="subscriber-add" class="admin-heading">{{ __('admin.subscribers.add_title') }}</h2>
                <p class="form-help mt-0">{{ __('admin.subscribers.add_help') }}</p>
                <form wire:submit="add" class="space-y-4" novalidate>
                    <div>
                        <label for="new-email" class="form-label">{{ __('admin.subscribers.email') }}</label>
                        <input id="new-email" type="email" wire:model="newEmail" class="form-input" required>
                        <x-admin.field-error for="newEmail" />
                    </div>
                    <div>
                        <label for="new-name" class="form-label">{{ __('admin.subscribers.name') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                        <input id="new-name" type="text" wire:model="newName" class="form-input" maxlength="120">
                        <x-admin.field-error for="newName" />
                    </div>
                    <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="add">{{ __('admin.subscribers.add_submit') }}</x-button>
                </form>
            </section>
        </aside>
    </div>
</div>
