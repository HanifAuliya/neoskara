<x-auth-card :title="$state === 'done' ? __('store.newsletter.unsubscribed_title') : __('store.newsletter.unsubscribe_title')">
    @if ($state === 'ask')
        <p class="text-ink-muted">{{ __('store.newsletter.unsubscribe_text', ['email' => $email]) }}</p>
        <form method="POST" action="{{ $actionUrl }}" class="mt-6">
            @csrf
            <x-button type="submit">{{ __('store.newsletter.unsubscribe_button') }}</x-button>
        </form>
    @elseif ($state === 'done')
        <p role="status" class="text-ink-muted">{{ __('store.newsletter.unsubscribed_text') }}</p>
        <x-button class="mt-6" variant="outline" :href="route('home')">{{ __('store.newsletter.back_home') }}</x-button>
    @else
        <p class="text-ink-muted">{{ __('store.newsletter.invalid_link') }}</p>
        <x-button class="mt-6" variant="outline" :href="route('home')">{{ __('store.newsletter.back_home') }}</x-button>
    @endif
</x-auth-card>
