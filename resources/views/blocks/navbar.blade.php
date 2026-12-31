@php
    use App\Support\BlockLayout;
    use App\Support\PublicImage;

    $content = $block['content'];
    $s = $block['settings'];
    $items = array_values(array_filter($content['items'], fn (array $item): bool => $item['visible'] && filled($item['label'])));
    $sticky = $s['sticky'] === 'yes';
    $transparent = $s['transparent'] === 'yes';
    $centerLogo = $s['logo_position'] === 'center';
    // Logo di tengah memakai area tengah, jadi menu "tengah" pindah ke kiri.
    $menuArea = $centerLogo && $s['menu_position'] === 'center' ? 'left' : $s['menu_position'];
    $logoWidth = ['sm' => 'w-24 md:w-28', 'md' => 'w-31 md:w-37.5', 'lg' => 'w-36 md:w-48'][$s['logo_size']] ?? 'w-31 md:w-37.5';
    $menuId = 'mobile-menu-'.$block['id'];
    // Logo di tengah menyisakan separuh lebar untuk menu, jadi menu lengkap baru tampil mulai layar xl.
    $wide = $centerLogo && $items !== [];
    $deskMenu = $wide ? 'hidden xl:block' : 'hidden lg:block';
    // Dengan logo di tengah, tombol menu tetap tampil di desktop (mockup): membuka menu lengkap + akun.
    $mobileOnly = $wide ? '' : 'lg:hidden';
    $linkClass = 'relative whitespace-nowrap py-1.5 font-semibold uppercase '.($wide ? 'text-[12px] tracking-[0.12em] 2xl:text-[13px] 2xl:tracking-[0.14em]' : 'text-[13px] tracking-[0.14em]').' after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:origin-left after:scale-x-0 after:bg-accent after:transition-transform after:duration-300 hover:after:scale-x-100';
    $iconClass = 'inline-grid size-11 place-items-center rounded-full hover:bg-ink/10';
    // Latar bawaan: transparan di atas hero sampai halaman digulir, atau gelap semi-transparan.
    $hasCustomBg = $s['background'] !== 'auto';
    // Ikon akun: ke "Akun saya" kalau sudah masuk, selain itu ke halaman masuk.
    $signedIn = auth()->check();
    $accountHref = $editing ? '#' : ($signedIn ? route('account') : route('login'));
    $accountLabel = $signedIn ? __('store.nav.account') : __('store.nav.login');
    // Jumlah barang di keranjang; diperbarui langsung lewat event Livewire `cart-updated`.
    $cartCount = $editing || ! $content['show_cart'] ? 0 : app(\App\Support\Cart\CartResolver::class)->count();
@endphp

<header
    {{ $attrs->merge([
        'class' => trim(implode(' ', [
            'z-50 border-b border-transparent transition-colors duration-300',
            $sticky ? 'sticky top-0' : 'relative',
            $transparent ? '-mb-16 md:-mb-18' : '',
            $hasCustomBg ? BlockLayout::section($s, '') : '',
        ])),
    ]) }}
    x-data="{ open: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 8"
    x-on:scroll.window.passive="scrolled = window.scrollY > 8"
    x-on:keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    @unless ($hasCustomBg)
        x-bind:class="{{ $transparent ? "scrolled || open ? 'bg-surface/95 backdrop-blur-md border-line' : 'bg-transparent'" : "(scrolled || open ? 'border-line ' : 'border-transparent ') + 'bg-surface/95 backdrop-blur-md'" }}"
    @endunless
>
    {{-- Tiga area: kiri / tengah / kanan. Logo dan menu ditempatkan sesuai pengaturan blok. --}}
    <div class="{{ BlockLayout::inner($s, 'grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-2 md:h-18 md:gap-6') }}">
        <div class="flex min-w-0 items-center gap-6 lg:gap-8">
            @if ($items !== [])
                <button
                    type="button"
                    x-ref="menuButton"
                    x-on:click="open = !open"
                    x-bind:aria-expanded="open.toString()"
                    x-bind:aria-label="open ? @js(__('store.nav.close_menu')) : @js(__('store.nav.open_menu'))"
                    aria-controls="{{ $menuId }}"
                    aria-expanded="false"
                    aria-label="{{ __('store.nav.open_menu') }}"
                    class="-ml-2.5 inline-grid size-11 shrink-0 place-items-center rounded-full hover:bg-ink/10 {{ $mobileOnly }}"
                >
                    <span class="relative block h-3.5 w-5" aria-hidden="true">
                        <span class="absolute top-0 left-0 h-[1.6px] w-full bg-current transition-transform duration-300 ease-brand" x-bind:class="open && 'translate-y-[6px] rotate-45'"></span>
                        <span class="absolute top-[6px] left-0 h-[1.6px] w-full bg-current transition-opacity duration-300" x-bind:class="open && 'opacity-0'"></span>
                        <span class="absolute top-[12px] left-0 h-[1.6px] w-full bg-current transition-transform duration-300 ease-brand" x-bind:class="open && '-translate-y-[6px] -rotate-45'"></span>
                    </span>
                </button>
            @endif
            @unless ($centerLogo)
                @include('blocks.partials.navbar-logo')
            @endunless
            @if ($menuArea === 'left')
                @include('blocks.partials.navbar-menu')
            @endif
        </div>

        <div class="flex items-center justify-center">
            @if ($centerLogo)
                @include('blocks.partials.navbar-logo')
            @elseif ($menuArea === 'center')
                @include('blocks.partials.navbar-menu')
            @endif
        </div>

        <div class="flex items-center justify-end gap-6 lg:gap-8">
            @if ($menuArea === 'right')
                @include('blocks.partials.navbar-menu')
            @endif
            <div class="flex items-center gap-1">
                @if ($content['show_search'])
                    <a href="{{ route('shop') }}#catalog-search" class="{{ $iconClass }}" aria-label="{{ __('store.nav.search') }}">
                        <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" />
                        </svg>
                    </a>
                @endif
                @if ($content['show_account'])
                    <a href="{{ $accountHref }}" class="hidden size-11 place-items-center rounded-full hover:bg-ink/10 sm:inline-grid" aria-label="{{ $accountLabel }}" title="{{ $accountLabel }}">
                        <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.75" /><path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
                        </svg>
                    </a>
                @endif
                @if ($content['show_cart'])
                    <a
                        href="{{ $editing ? '#' : route('cart') }}"
                        class="relative -mr-2.5 {{ $iconClass }}"
                        x-data="{ count: @js($cartCount) }"
                        x-on:cart-updated.window="count = $event.detail.count ?? count"
                        title="{{ __('store.nav.cart') }}"
                        data-cart-link
                    >
                        <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 8h14l-1.2 11.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8L5 8Z" /><path d="M9 8V6.5a3 3 0 0 1 6 0V8" />
                        </svg>
                        <span class="sr-only">{{ __('store.nav.cart') }}</span>
                        <span
                            x-show="count > 0"
                            @if ($cartCount === 0) x-cloak @endif
                            class="absolute top-1 right-0.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-accent px-1 text-[10px] leading-none font-bold text-on-accent tabular-nums"
                        ><span x-text="count > 99 ? '99+' : count" data-cart-count>{{ $cartCount > 99 ? '99+' : $cartCount }}</span><span class="sr-only"> {{ __('store.nav.cart_items') }}</span></span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if ($items !== [])
        <nav
            id="{{ $menuId }}"
            x-show="open"
            x-cloak
            x-transition:enter="transition duration-300 ease-brand"
            x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:leave="transition duration-200"
            x-transition:leave-end="opacity-0"
            aria-label="{{ __('store.nav.label') }}"
            class="absolute inset-x-0 top-full h-[calc(100dvh-4rem)] overflow-y-auto bg-surface md:h-[calc(100dvh-4.5rem)] {{ $mobileOnly }}"
        >
            <div class="mx-auto w-full max-w-[calc(80rem+6rem)] px-4 py-6 sm:px-8">
                <ul>
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['href'] ?: '#' }}" x-on:click="open = false" class="font-condensed block border-b border-line py-4 text-3xl font-extrabold uppercase">{{ $item['label'] }}</a>
                            @if ($item['children'] !== [])
                                <ul class="border-b border-line py-2 pl-4">
                                    @foreach ($item['children'] as $child)
                                        <li><a href="{{ $child['href'] }}" x-on:click="open = false" class="block py-2 text-sm font-semibold tracking-[0.14em] text-ink-muted uppercase">{{ $child['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                    @if ($content['show_account'])
                        <li>
                            <a href="{{ $accountHref }}" x-on:click="open = false" class="block py-4 text-sm font-semibold tracking-[0.14em] text-ink-muted uppercase">{{ $accountLabel }}</a>
                        </li>
                    @endif
                </ul>
            </div>
        </nav>
    @endif
</header>
