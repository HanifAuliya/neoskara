@php
    $home = route('home');
    $links = [
        ['label' => __('store.nav.shop'), 'href' => route('shop')],
        ['label' => __('store.nav.campaign'), 'href' => route('collections.show', 'saveborneo')],
        ['label' => __('store.nav.community'), 'href' => $home.'#neofc'],
        ['label' => __('store.nav.about'), 'href' => $home.'#tentang'],
    ];
    $announcement = \App\Support\HomeContent::announcement();
@endphp

<div class="bg-accent px-4 py-2.5 text-center text-[11px] tracking-[0.1em] text-on-accent uppercase sm:text-xs sm:tracking-[0.16em]">
    <a href="{{ $home.$announcement['href'] }}" class="hover:underline">
        {{ $announcement['text'] }} <strong class="font-extrabold">{{ $announcement['highlight'] }}</strong> now <span aria-hidden="true">→</span>
    </a>
</div>

<header
    x-data="{ open: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 8"
    x-on:scroll.window.passive="scrolled = window.scrollY > 8"
    x-on:keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-bind:class="scrolled || open ? 'border-line' : 'border-transparent'"
    class="sticky top-0 z-50 border-b border-transparent bg-surface/80 backdrop-blur-md transition-colors duration-300"
>
    <x-container class="flex h-16 items-center gap-2 md:h-18 md:gap-6">
        <button
            type="button"
            x-ref="menuButton"
            x-on:click="open = !open"
            x-bind:aria-expanded="open.toString()"
            x-bind:aria-label="open ? @js(__('store.nav.close_menu')) : @js(__('store.nav.open_menu'))"
            aria-controls="mobile-menu"
            aria-expanded="false"
            aria-label="{{ __('store.nav.open_menu') }}"
            class="-ml-2.5 inline-grid size-11 place-items-center rounded-full hover:bg-ink/10 md:hidden"
        >
            <span class="relative block h-3.5 w-5" aria-hidden="true">
                <span class="absolute top-0 left-0 h-[1.6px] w-full bg-current transition-transform duration-300 ease-brand" x-bind:class="open && 'translate-y-[6px] rotate-45'"></span>
                <span class="absolute top-[6px] left-0 h-[1.6px] w-full bg-current transition-opacity duration-300" x-bind:class="open && 'opacity-0'"></span>
                <span class="absolute top-[12px] left-0 h-[1.6px] w-full bg-current transition-transform duration-300 ease-brand" x-bind:class="open && '-translate-y-[6px] -rotate-45'"></span>
            </span>
        </button>

        <a href="{{ $home }}" class="mr-auto shrink-0">
            <img src="{{ asset('images/brand/logo.png') }}" alt="{{ __('store.brand_home') }}" width="217" height="59" class="h-auto w-31 md:w-37.5">
        </a>

        <nav aria-label="{{ __('store.nav.label') }}" class="hidden md:block">
            <ul class="flex items-center gap-6 lg:gap-8">
                @foreach ($links as $link)
                    <li>
                        <a
                            href="{{ $link['href'] }}"
                            class="relative py-1.5 text-[13px] font-semibold tracking-[0.14em] uppercase after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:origin-left after:scale-x-0 after:bg-accent after:transition-transform after:duration-300 hover:after:scale-x-100"
                        >{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-1">
            {{-- Akun dan keranjang dibuat di Tahap 4. --}}
            <a href="{{ route('shop') }}#catalog-search" class="inline-grid size-11 place-items-center rounded-full hover:bg-ink/10" aria-label="{{ __('store.nav.search') }}">
                <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" />
                </svg>
            </a>
            <a href="#" class="hidden size-11 place-items-center rounded-full hover:bg-ink/10 sm:inline-grid" aria-label="{{ __('store.nav.account') }}">
                <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="3.75" /><path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
                </svg>
            </a>
            <a href="#" class="-mr-2.5 inline-grid size-11 place-items-center rounded-full hover:bg-ink/10" aria-label="{{ __('store.nav.cart') }}">
                <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 8h14l-1.2 11.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8L5 8Z" /><path d="M9 8V6.5a3 3 0 0 1 6 0V8" />
                </svg>
            </a>
        </div>
    </x-container>

    <nav
        id="mobile-menu"
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-300 ease-brand"
        x-transition:enter-start="-translate-y-2 opacity-0"
        x-transition:leave="transition duration-200"
        x-transition:leave-end="opacity-0"
        aria-label="{{ __('store.nav.label') }}"
        class="absolute inset-x-0 top-full h-[calc(100dvh-4rem)] overflow-y-auto bg-surface md:hidden"
    >
        <x-container class="py-6">
            <ul>
                @foreach ($links as $link)
                    <li>
                        <a
                            href="{{ $link['href'] }}"
                            x-on:click="open = false"
                            class="font-condensed block border-b border-line py-4 text-3xl font-extrabold uppercase"
                        >{{ $link['label'] }}</a>
                    </li>
                @endforeach
                <li>
                    <a href="#" x-on:click="open = false" class="block py-4 text-sm font-semibold tracking-[0.14em] text-ink-muted uppercase">{{ __('store.nav.account') }}</a>
                </li>
            </ul>
        </x-container>
    </nav>
</header>
