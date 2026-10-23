@php
    $links = [
        ['label' => __('store.nav.home'), 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => __('store.nav.collections'), 'href' => '#', 'active' => false],
        ['label' => __('store.nav.lookbook'), 'href' => '#', 'active' => false],
        ['label' => __('store.nav.about'), 'href' => '#', 'active' => false],
    ];
@endphp

<header
    x-data="{ open: false }"
    x-on:keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
    class="sticky top-0 z-40 border-b border-line bg-surface/95 backdrop-blur"
>
    <x-container class="flex h-16 items-center justify-between gap-4">
        <div class="flex flex-1 items-center md:hidden">
            <button
                type="button"
                x-ref="menuButton"
                x-on:click="open = !open"
                x-bind:aria-expanded="open.toString()"
                x-bind:aria-label="open ? @js(__('store.nav.close_menu')) : @js(__('store.nav.open_menu'))"
                aria-controls="mobile-menu"
                aria-expanded="false"
                aria-label="{{ __('store.nav.open_menu') }}"
                class="-ml-2 inline-flex size-10 items-center justify-center"
            >
                <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <a href="{{ route('home') }}" class="text-lg font-bold tracking-brand md:flex-1">
            NEOSKARA
        </a>

        <nav aria-label="{{ __('store.nav.label') }}" class="hidden md:block">
            <ul class="flex items-center gap-8 text-sm font-medium">
                @foreach ($links as $link)
                    <li>
                        <a
                            href="{{ $link['href'] }}"
                            @if ($link['active']) aria-current="page" @endif
                            @class([
                                'border-b-2 py-1 transition-colors',
                                'border-ink' => $link['active'],
                                'border-transparent text-ink-muted hover:text-ink' => ! $link['active'],
                            ])
                        >{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex flex-1 items-center justify-end gap-1">
            <a href="#" class="inline-flex size-10 items-center justify-center" aria-label="{{ __('store.nav.search') }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </a>
            <a href="#" class="hidden size-10 items-center justify-center sm:inline-flex" aria-label="{{ __('store.nav.account') }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </a>
            <a href="#" class="relative inline-flex size-10 items-center justify-center" aria-label="{{ __('store.nav.cart') }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                </svg>
            </a>
        </div>
    </x-container>

    <nav
        id="mobile-menu"
        x-show="open"
        x-cloak
        x-transition.opacity
        aria-label="{{ __('store.nav.label') }}"
        class="border-t border-line bg-surface md:hidden"
    >
        <x-container as="ul" class="flex flex-col py-2">
            @foreach ($links as $link)
                <li>
                    <a
                        href="{{ $link['href'] }}"
                        @if ($link['active']) aria-current="page" @endif
                        @class(['block py-3 text-base', 'font-semibold' => $link['active'], 'text-ink-muted' => ! $link['active']])
                    >{{ $link['label'] }}</a>
                </li>
            @endforeach
            <li class="border-t border-line">
                <a href="#" class="block py-3 text-base text-ink-muted">{{ __('store.nav.account') }}</a>
            </li>
        </x-container>
    </nav>
</header>
