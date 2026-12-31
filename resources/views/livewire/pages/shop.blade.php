<div x-data="{ filtersOpen: false }" x-on:keydown.escape.window="filtersOpen = false" x-effect="document.body.classList.toggle('overflow-hidden', filtersOpen)">
    {{-- Kepala halaman: koleksi pakai banner, kategori & semua produk pakai judul besar. --}}
    @if ($collection && $collection->banner_path)
        <section class="relative isolate overflow-hidden border-b border-line">
            <img
                src="{{ $collection->bannerUrl() }}"
                alt="{{ $collection->banner_alt }}"
                fetchpriority="high"
                style="object-position: {{ $collection->bannerFocusCss() }}"
                class="absolute inset-0 -z-10 h-full w-full object-cover opacity-45"
            >
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-surface via-surface/60 to-transparent"></div>
            <x-container class="pt-24 pb-10 md:pt-40 md:pb-16">
                <x-kicker>{{ __('store.catalog.collection_kicker') }}</x-kicker>
                <h1 class="mt-2.5 font-serif text-[clamp(2.75rem,8vw,6.5rem)] leading-none font-bold tracking-[0.02em] [font-stretch:normal]">{{ $pageTitle }}</h1>
                @if (filled($collection->description))
                    <p class="mt-4 max-w-[36em] text-ink-muted md:text-lg">{{ $collection->description }}</p>
                @endif
            </x-container>
        </section>
    @else
        <x-container class="pt-8 md:pt-14">
            <nav aria-label="{{ __('store.catalog.breadcrumb') }}" class="text-xs tracking-[0.12em] text-ink-muted uppercase">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-ink">{{ __('store.home.title') }}</a>
                <span aria-hidden="true" class="mx-1.5">/</span>
                @if ($category)
                    <a href="{{ route('shop') }}" wire:navigate class="hover:text-ink">{{ __('store.nav.shop') }}</a>
                    <span aria-hidden="true" class="mx-1.5">/</span>
                    <span aria-current="page" class="text-ink">{{ $category->name }}</span>
                @else
                    <span aria-current="page" class="text-ink">{{ __('store.nav.shop') }}</span>
                @endif
            </nav>
            <h1 class="mt-3 text-[clamp(2.25rem,5vw,3.75rem)]">{{ $pageTitle }}</h1>
        </x-container>
    @endif

    <x-container class="pt-6 pb-16 md:pt-10 md:pb-28">
        {{-- Kategori: tautan biasa supaya tiap kategori punya URL sendiri. --}}
        @unless ($collection)
            <nav aria-label="{{ __('store.catalog.categories') }}" class="-mx-1 mb-6 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [mask-image:linear-gradient(to_right,#000_85%,transparent)] lg:hidden">
                @foreach ([null, ...$options['categories']] as $item)
                    @php($current = $item === null ? $category === null : $category?->is($item))
                    <a
                        href="{{ $item ? route('categories.show', $item) : route('shop') }}"
                        wire:navigate
                        @if ($current) aria-current="page" @endif
                        class="inline-flex min-h-10 flex-none items-center rounded-full border border-line px-4.5 text-xs font-semibold tracking-[0.12em] uppercase transition-colors hover:border-ink aria-[current=page]:border-ink aria-[current=page]:bg-ink aria-[current=page]:text-surface"
                    >{{ $item->name ?? __('store.catalog.all_categories') }}</a>
                @endforeach
            </nav>
        @endunless

        <div class="grid gap-8 lg:grid-cols-[15rem_1fr] lg:gap-12 xl:grid-cols-[16.5rem_1fr]">
            {{-- Latar gelap drawer filter di mobile. --}}
            <div
                x-show="filtersOpen"
                x-cloak
                x-transition.opacity
                x-on:click="filtersOpen = false"
                class="fixed inset-0 z-[70] bg-black/60 lg:hidden"
                aria-hidden="true"
            ></div>

            <aside
                id="catalog-filters"
                aria-label="{{ __('store.catalog.filters') }}"
                x-bind:class="filtersOpen && 'max-lg:translate-x-0!'"
                class="max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-[75] max-lg:flex max-lg:w-[min(22rem,88vw)] max-lg:-translate-x-full max-lg:flex-col max-lg:bg-surface max-lg:transition-transform max-lg:duration-300 max-lg:ease-brand"
            >
                <div class="flex items-center justify-between border-b border-line px-5 py-4 lg:hidden">
                    <h2 class="text-lg">{{ __('store.catalog.filters') }}</h2>
                    <button type="button" x-on:click="filtersOpen = false" class="-mr-2 inline-grid size-11 place-items-center rounded-full hover:bg-ink/10" aria-label="{{ __('store.catalog.close_filters') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    </button>
                </div>

                <div class="space-y-8 max-lg:flex-1 max-lg:overflow-y-auto max-lg:px-5 max-lg:py-6 lg:sticky lg:top-28 lg:border lg:border-line lg:p-6">
                    <label class="relative hidden lg:block">
                        <span class="sr-only">{{ __('store.catalog.search') }}</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" />
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            maxlength="{{ \App\Actions\Catalog\ProductFilter::MAX_SEARCH_LENGTH }}"
                            placeholder="{{ __('store.catalog.search_placeholder') }}"
                            class="h-11 w-full rounded-(--radius-field) border border-line bg-surface pr-3 pl-10 text-sm placeholder:text-ink-subtle focus:border-ink focus:outline-none"
                        >
                    </label>

                    @unless ($collection)
                        <nav aria-label="{{ __('store.catalog.categories') }}" class="hidden lg:block">
                            <h2 class="mb-3 text-xs leading-normal font-bold tracking-[0.18em] uppercase [font-stretch:normal]">{{ __('store.catalog.categories') }}</h2>
                            <ul class="space-y-0.5">
                                @foreach ([null, ...$options['categories']] as $item)
                                    @php($current = $item === null ? $category === null : $category?->is($item))
                                    <li>
                                        <a
                                            href="{{ $item ? route('categories.show', $item) : route('shop') }}"
                                            wire:navigate
                                            @if ($current) aria-current="page" @endif
                                            class="group flex items-center gap-3 py-1.5 text-sm text-ink-muted transition-colors hover:text-ink aria-[current=page]:font-semibold aria-[current=page]:text-ink"
                                        >
                                            <span class="size-4 rounded-[3px] border border-ink/40 transition-colors group-aria-[current=page]:border-ink group-aria-[current=page]:bg-ink" aria-hidden="true"></span>
                                            {{ $item->name ?? __('store.catalog.all_categories') }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    @endunless

                    @if ($options['sizes']->isNotEmpty())
                        <fieldset>
                            <legend class="mb-3 text-xs font-bold tracking-[0.18em] uppercase">{{ __('store.catalog.size') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($options['sizes'] as $size)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" wire:model.live="sizes" value="{{ $size->code }}" class="peer sr-only">
                                        <span class="inline-grid h-10 min-w-12 place-items-center rounded-(--radius-field) border border-line px-3 text-sm font-semibold transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-surface peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-flame hover:border-ink">{{ $size->code }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    @if ($options['colors']->isNotEmpty())
                        <fieldset>
                            <legend class="mb-3 text-xs font-bold tracking-[0.18em] uppercase">{{ __('store.catalog.color') }}</legend>
                            <div class="space-y-1">
                                @foreach ($options['colors'] as $color)
                                    <label class="flex cursor-pointer items-center gap-3 py-1.5 text-sm">
                                        <input type="checkbox" wire:model.live="colors" value="{{ $color->slug }}" class="peer sr-only">
                                        <span class="size-5 rounded-full border border-ink/40 ring-offset-2 ring-offset-surface peer-checked:ring-2 peer-checked:ring-ink peer-focus-visible:outline-2 peer-focus-visible:outline-flame" style="background-color: {{ $color->hex_code }}" aria-hidden="true"></span>
                                        <span class="text-ink-muted peer-checked:text-ink">{{ $color->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <fieldset>
                        <legend class="mb-3 text-xs font-bold tracking-[0.18em] uppercase">{{ __('store.catalog.availability') }}</legend>
                        <label class="flex cursor-pointer items-center gap-3 py-1.5 text-sm">
                            <input type="checkbox" wire:model.live="inStock" class="peer sr-only">
                            <span class="grid size-4 place-items-center rounded-[3px] border border-ink/40 text-surface peer-checked:border-ink peer-checked:bg-ink peer-focus-visible:outline-2 peer-focus-visible:outline-flame" aria-hidden="true">
                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10" /></svg>
                            </span>
                            <span class="text-ink-muted peer-checked:text-ink">{{ __('store.catalog.availability_in_stock') }}</span>
                        </label>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-3 text-xs font-bold tracking-[0.18em] uppercase">{{ __('store.catalog.price') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['minPrice' => 'price_min', 'maxPrice' => 'price_max'] as $field => $label)
                                <label>
                                    <span class="mb-1 block text-xs text-ink-muted">{{ __('store.catalog.'.$label) }}</span>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        step="1000"
                                        wire:model.live.debounce.600ms="{{ $field }}"
                                        class="h-10 w-full rounded-(--radius-field) border border-line bg-surface-raised px-2.5 text-sm focus:border-ink focus:outline-none"
                                    >
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if ($hasFilters)
                        <button type="button" wire:click="clearFilters" class="text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase underline underline-offset-4 hover:text-ink">
                            {{ __('store.catalog.clear_filters') }}
                        </button>
                    @endif
                </div>

                <div class="border-t border-line p-5 lg:hidden">
                    <x-button x-on:click="filtersOpen = false" class="w-full">{{ __('store.catalog.show_results', ['count' => $products->total()]) }}</x-button>
                </div>
            </aside>

            <section aria-labelledby="catalog-results" wire:loading.class="opacity-60" class="min-w-0 transition-opacity">
            {{-- Bilah atas: pencarian, urutan, tombol filter (mobile). --}}
            <div class="mb-6 flex flex-wrap items-center gap-3 border-b border-line pb-4">
                <label class="relative min-w-0 flex-1 basis-56 lg:hidden">
                    <span class="sr-only">{{ __('store.catalog.search') }}</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" />
                    </svg>
                    <input
                        id="catalog-search"
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        maxlength="{{ \App\Actions\Catalog\ProductFilter::MAX_SEARCH_LENGTH }}"
                        placeholder="{{ __('store.catalog.search_placeholder') }}"
                        class="h-11 w-full rounded-(--radius-field) border border-line bg-surface-raised pr-3 pl-10 text-sm placeholder:text-ink-subtle focus:border-ink focus:outline-none"
                    >
                </label>

                <button
                    type="button"
                    x-on:click="filtersOpen = true"
                    aria-controls="catalog-filters"
                    x-bind:aria-expanded="filtersOpen.toString()"
                    aria-expanded="false"
                    class="inline-flex h-11 items-center gap-2 rounded-(--radius-field) border border-line px-4 text-xs font-bold tracking-[0.14em] uppercase hover:border-ink lg:hidden"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8" /><circle cx="16" cy="7" r="2" /><circle cx="10" cy="17" r="2" /></svg>
                    {{ __('store.catalog.filters') }}
                    @if ($activeFilterCount > 0)
                        <span class="grid size-5 place-items-center rounded-full bg-accent text-[10px] text-on-accent">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <p id="catalog-results" class="hidden text-[13px] text-ink-muted lg:block" aria-live="polite">
                    {{ trans_choice('store.catalog.result_count', $products->total(), ['count' => $products->total()]) }}
                </p>

                <label class="flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase lg:ml-auto">
                    <span class="max-sm:sr-only">{{ __('store.catalog.sort') }}</span>
                    <select wire:model.live="sort" class="h-11 rounded-(--radius-field) border border-line bg-surface-raised px-3 text-sm tracking-normal text-ink normal-case focus:border-ink focus:outline-none">
                        @foreach ($sortOptions as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

                <p class="mb-5 text-[13px] text-ink-muted lg:hidden">
                    {{ trans_choice('store.catalog.result_count', $products->total(), ['count' => $products->total()]) }}
                </p>

                @if ($products->isEmpty())
                    <div class="border border-dashed border-line px-6 py-16 text-center">
                        <h2 class="text-2xl">{{ __('store.catalog.empty_title') }}</h2>
                        <p class="mt-2 text-ink-muted">{{ __('store.catalog.empty_text') }}</p>
                        @if ($hasFilters)
                            <x-button variant="outline" wire:click="clearFilters" class="mt-6">{{ __('store.catalog.clear_filters') }}</x-button>
                        @endif
                    </div>
                @else
                    <ul class="grid grid-cols-2 gap-x-3 gap-y-6 md:grid-cols-3 md:gap-x-5 md:gap-y-9">
                        @foreach ($products as $product)
                            <li wire:key="product-{{ $product->id }}">
                                <x-product-card :product="$product" />
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-10">
                        {{ $products->links() }}
                    </div>
                @endif
            </section>
        </div>
    </x-container>
</div>
