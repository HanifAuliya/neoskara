@php
    $home = route('home');
    $groups = [
        __('store.footer.shop') => [
            ['label' => __('store.footer.all_products'), 'href' => route('shop')],
            ...$footerCategories->map(fn ($category) => ['label' => $category->name, 'href' => route('categories.show', $category)])->all(),
            ['label' => __('store.nav.campaign'), 'href' => route('collections.show', 'saveborneo')],
            ['label' => __('store.nav.community'), 'href' => $home.'#neofc'],
        ],
        // Halaman bantuan dibuat di tahap SEO dan halaman info.
        __('store.footer.help') => [
            ['label' => __('store.footer.size_guide'), 'href' => '#'],
            ['label' => __('store.footer.preorder_guide'), 'href' => '#'],
            ['label' => __('store.footer.shipping'), 'href' => '#'],
            ['label' => __('store.footer.returns'), 'href' => '#'],
        ],
    ];
@endphp

<footer class="bg-surface-deep pt-12 text-sm text-ink-muted md:pt-20">
    <x-container class="grid grid-cols-2 gap-8 md:grid-cols-[1.6fr_repeat(3,1fr)]">
        <div class="col-span-2 md:col-span-1">
            <img src="{{ asset('images/brand/logo-white.png') }}" alt="Neoskara" width="217" height="59" class="h-auto w-42.5" loading="lazy">
            <p class="mt-4 max-w-[24em]">{{ __('store.footer.address') }}</p>
        </div>

        @foreach ($groups as $title => $items)
            <div>
                <h2 class="mb-3.5 text-xs leading-normal font-bold tracking-[0.18em] text-ink uppercase [font-stretch:normal]">{{ $title }}</h2>
                <ul class="space-y-2">
                    @foreach ($items as $item)
                        <li><a href="{{ $item['href'] }}" class="hover:text-ink">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="mb-3.5 text-xs leading-normal font-bold tracking-[0.18em] text-ink uppercase [font-stretch:normal]">{{ __('store.footer.follow') }}</h2>
            <ul class="space-y-2">
                @foreach (\App\Support\HomeContent::socials() as $social)
                    <li><a href="{{ $social['href'] }}" target="_blank" rel="noopener" class="hover:text-ink">{{ $social['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </x-container>

    <x-container class="mt-12 flex flex-wrap justify-between gap-2 border-t border-line pt-5 pb-7 text-xs tracking-[0.08em] uppercase">
        <p>{{ __('store.footer.copyright', ['year' => now()->year]) }}</p>
        <p>{{ __('store.footer.origin') }}</p>
    </x-container>
</footer>
