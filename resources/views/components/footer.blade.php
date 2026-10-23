@php
    $groups = [
        __('store.footer.help') => [
            __('store.footer.shipping'),
            __('store.footer.returns'),
            __('store.footer.size_guide'),
            __('store.footer.faq'),
        ],
        __('store.footer.policies') => [
            __('store.footer.privacy'),
            __('store.footer.terms'),
        ],
    ];

    $socials = [
        ['label' => 'Instagram', 'href' => '#'],
        ['label' => 'TikTok', 'href' => '#'],
        ['label' => 'YouTube', 'href' => '#'],
    ];
@endphp

<footer class="mt-24 border-t border-line bg-surface-muted">
    <x-container class="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-3">
            <a href="{{ route('home') }}" class="text-lg font-bold tracking-brand">NEOSKARA</a>
            <p class="mt-3 max-w-xs text-sm text-ink-muted">{{ __('store.tagline') }}</p>
        </div>

        @foreach ($groups as $title => $items)
            <div class="lg:col-span-2">
                <h2 class="text-xs font-semibold uppercase tracking-wider">{{ $title }}</h2>
                <ul class="mt-4 space-y-2 text-sm text-ink-muted">
                    @foreach ($items as $item)
                        <li><a href="#" class="hover:text-ink hover:underline">{{ $item }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div class="lg:col-span-2">
            <h2 class="text-xs font-semibold uppercase tracking-wider">{{ __('store.footer.contact') }}</h2>
            <address class="mt-4 space-y-2 text-sm not-italic text-ink-muted">
                <a href="mailto:{{ __('store.footer.contact_email') }}" class="block hover:text-ink hover:underline">{{ __('store.footer.contact_email') }}</a>
                <p>{{ __('store.footer.contact_hours') }}</p>
            </address>
            <h2 class="mt-6 text-xs font-semibold uppercase tracking-wider">{{ __('store.footer.social') }}</h2>
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-sm text-ink-muted">
                @foreach ($socials as $social)
                    <li><a href="{{ $social['href'] }}" class="hover:text-ink hover:underline">{{ $social['label'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="sm:col-span-2 lg:col-span-3" x-data="{ submitted: false }">
            <h2 class="text-xs font-semibold uppercase tracking-wider">{{ __('store.footer.newsletter') }}</h2>
            <p class="mt-4 text-sm text-ink-muted">{{ __('store.footer.newsletter_text') }}</p>
            <form class="mt-4 flex gap-2" x-on:submit.prevent="submitted = true">
                <label for="newsletter-email" class="sr-only">{{ __('store.footer.newsletter_email') }}</label>
                <input
                    id="newsletter-email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="{{ __('store.footer.newsletter_placeholder') }}"
                    class="h-11 min-w-0 flex-1 border border-line bg-surface px-3 text-sm placeholder:text-ink-subtle"
                >
                <x-button type="submit">{{ __('store.footer.newsletter_submit') }}</x-button>
            </form>
            <p x-show="submitted" x-cloak role="status" class="mt-2 text-sm text-ink-muted">{{ __('store.footer.newsletter_soon') }}</p>
        </div>
    </x-container>

    <div class="border-t border-line">
        <x-container class="py-6 text-xs text-ink-subtle">
            {{ __('store.footer.copyright', ['year' => now()->year]) }}
        </x-container>
    </div>
</footer>
