<x-auth-card :title="$state === 'confirmed' ? __('store.newsletter.confirmed_title') : __('store.newsletter.confirm_title')">
    @if ($state === 'ask')
        <p class="text-ink-muted">{{ __('store.newsletter.confirm_text') }}</p>
        <form method="POST" action="{{ $actionUrl }}" class="mt-6">
            @csrf
            <x-button type="submit">{{ __('store.newsletter.confirm_button') }}</x-button>
        </form>
    @elseif ($state === 'confirmed')
        <p role="status" class="text-ink-muted">{{ __('store.newsletter.confirmed_text') }}</p>
        <x-button class="mt-6" variant="outline" :href="route('shop')">{{ __('store.catalog.see_all') }}</x-button>
    @else
        <p class="text-ink-muted">{{ __('store.newsletter.confirm_invalid') }}</p>
        <x-button class="mt-6" variant="outline" :href="route('home')">{{ __('store.newsletter.back_home') }}</x-button>
    @endif
</x-auth-card>
