<div>
    <x-admin.page-header :title="__('admin.campaigns.title')">
        <p class="text-sm text-ink-muted">{{ trans_choice('admin.campaigns.subscribed_count', $subscribedCount, ['count' => $subscribedCount]) }}</p>
        <x-button :href="route('admin.campaigns.create')" size="sm">{{ __('admin.campaigns.create') }}</x-button>
    </x-admin.page-header>

    <div class="admin-card relative overflow-x-auto p-0 sm:p-0">
        <table class="w-full min-w-[44rem] text-left text-sm">
            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                <tr class="border-b border-line">
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.campaigns.fields.name') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.subscribers.filter_status') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.campaigns.sent') }} / {{ __('admin.campaigns.recipients') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.campaigns.updated_at') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($campaigns as $campaign)
                    <tr wire:key="campaign-{{ $campaign->id }}" class="border-b border-line/60 last:border-0">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.campaigns.edit', $campaign->id) }}" class="font-semibold hover:text-flame">{{ $campaign->name }}</a>
                            <p class="text-xs text-ink-subtle">{{ $campaign->subject }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$campaign->status->badgeVariant()">{{ $campaign->status->label() }}</x-badge>
                            @if ($campaign->status === \App\Enums\CampaignStatus::Scheduled && $campaign->scheduled_at)
                                <p class="mt-1 text-xs text-ink-muted">{{ __('admin.campaigns.scheduled_for', ['time' => $campaign->scheduled_at->translatedFormat('j M Y, H:i')]) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-muted">
                            {{ $campaign->sent_count }} / {{ $campaign->recipients_count }}
                            @if ($campaign->failed_count > 0)
                                <span class="block text-xs text-flame">{{ __('admin.campaigns.failed') }}: {{ $campaign->failed_count }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-muted">{{ $campaign->updated_at->translatedFormat('j M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-ink-muted">{{ __('admin.campaigns.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $campaigns->links() }}</div>
</div>
