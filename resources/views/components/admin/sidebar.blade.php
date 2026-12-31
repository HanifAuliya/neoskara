@php
    $links = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => __('admin.nav.dashboard')],
        ['route' => 'admin.analytics', 'active' => 'admin.analytics', 'label' => __('admin.nav.analytics')],
        ['route' => 'admin.home.edit', 'active' => 'admin.home.*', 'label' => __('admin.nav.home')],
        ['route' => 'admin.pages.index', 'active' => 'admin.pages.*', 'label' => __('admin.nav.pages')],
        ['route' => 'admin.site.header', 'active' => 'admin.site.header', 'label' => __('admin.nav.header')],
        ['route' => 'admin.site.footer', 'active' => 'admin.site.footer', 'label' => __('admin.nav.footer')],
        ['route' => 'admin.site.theme', 'active' => 'admin.site.theme', 'label' => __('admin.nav.theme')],
        ['route' => 'admin.products.index', 'active' => 'admin.products.*', 'label' => __('admin.nav.products')],
        ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => __('admin.nav.categories')],
        ['route' => 'admin.collections.index', 'active' => 'admin.collections.*', 'label' => __('admin.nav.collections')],
        ['route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'label' => __('admin.nav.orders')],
        ['route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'label' => __('admin.nav.customers')],
        ['route' => 'admin.subscribers.index', 'active' => 'admin.subscribers.*', 'label' => __('admin.nav.subscribers')],
        ['route' => 'admin.campaigns.index', 'active' => 'admin.campaigns.*', 'label' => __('admin.nav.campaigns')],
        ['route' => 'admin.security', 'active' => 'admin.security', 'label' => __('admin.nav.security')],
    ];
@endphp

<aside
    id="admin-sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-surface-raised transition-transform duration-300 ease-brand lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
    x-bind:class="menuOpen && 'translate-x-0'"
>
    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 border-b border-line px-6 py-5">
        <img src="{{ asset('images/brand/wordmark-black.png') }}" alt="Neoskara" width="450" height="84" class="h-auto w-28">
        <span class="text-[10px] font-bold tracking-[0.2em] text-flame uppercase">CMS</span>
    </a>

    <nav aria-label="{{ __('admin.nav.label') }}" class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-1">
            @foreach ($links as $link)
                @php($active = request()->routeIs($link['active']))
                <li>
                    <a
                        href="{{ route($link['route']) }}"
                        @if ($active) aria-current="page" @endif
                        @class([
                            'flex items-center gap-3 border-l-2 px-3 py-2.5 text-[13px] font-semibold tracking-[0.12em] uppercase transition-colors',
                            'border-accent bg-ink/5 text-ink' => $active,
                            'border-transparent text-ink-muted hover:bg-ink/5 hover:text-ink' => ! $active,
                        ])
                    >{{ $link['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="space-y-3 border-t border-line px-6 py-5 text-sm">
        <p class="truncate text-ink-muted">{{ auth()->user()?->name }}</p>
        <a href="{{ route('home') }}" class="block text-xs tracking-[0.12em] text-ink-muted uppercase hover:text-ink" target="_blank" rel="noopener">{{ __('admin.view_store') }} ↗</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">{{ __('admin.logout') }}</button>
        </form>
    </div>
</aside>
