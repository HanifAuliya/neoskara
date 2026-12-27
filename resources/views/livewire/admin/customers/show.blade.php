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
            <p class="form-help mt-5">{{ __('admin.customers.orders_soon') }}</p>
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
