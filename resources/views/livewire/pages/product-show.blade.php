@php
    /** @var \App\Models\Product $product */
    $firstAvailable = $product->variants->first(fn ($variant) => $variant->isInStock());
    $defaultColor = $firstAvailable->color_id ?? $colors->first()?->id;
    $images = $product->images;
    $soldOut = $product->isSoldOut();
@endphp

<div
    x-data="{
        color: @js($defaultColor),
        size: null,
        variants: @js($variantData),
        get variant() {
            return this.variants.find((v) => v.color === this.color && v.size === this.size) ?? null
        },
        pickColor(id) {
            this.color = id
            if (this.variant === null || this.variant.stock < 1) this.size = null
        },
        showImage(colorId) {
            return colorId === null || colorId === this.color
        },
    }"
>
    <x-container class="pt-6 pb-16 md:pt-10 md:pb-24">
        <nav aria-label="{{ __('store.catalog.breadcrumb') }}" class="mb-5 text-xs tracking-[0.12em] text-ink-muted uppercase md:mb-8">
            <a href="{{ route('shop') }}" wire:navigate class="hover:text-ink">{{ __('store.nav.shop') }}</a>
            <span aria-hidden="true" class="mx-1.5">/</span>
            <a href="{{ route('categories.show', $product->category) }}" wire:navigate class="hover:text-ink">{{ $product->category->name }}</a>
            <span aria-hidden="true" class="mx-1.5">/</span>
            <span aria-current="page" class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-[1.25fr_1fr] lg:gap-14">
            {{-- Galeri: geser di mobile, grid di desktop. Foto berganti mengikuti warna yang dipilih. --}}
            <section aria-label="{{ __('store.product.gallery') }}" class="-mx-4 sm:mx-0">
                <ul class="flex snap-x snap-mandatory gap-2 overflow-x-auto [scrollbar-width:none] sm:grid sm:grid-cols-2 sm:gap-3 sm:overflow-visible">
                    @foreach ($images as $image)
                        <li
                            wire:key="image-{{ $image->id }}"
                            x-show="showImage(@js($image->color_id))"
                            @class([
                                'w-[86%] flex-none snap-center sm:w-auto',
                                // Foto ganjil: foto pertama dibuat lebar supaya grid tidak menyisakan lubang.
                                'sm:col-span-2' => $loop->first && $images->count() % 2 === 1,
                            ])
                        >
                            <figure class="grain relative m-0 overflow-hidden bg-surface-raised">
                                <img
                                    src="{{ $image->url() }}"
                                    alt="{{ $image->alt }}"
                                    @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                    decoding="async"
                                    style="object-position: {{ $image->focusCss() }}"
                                    @class([
                                        'block w-full object-cover contrast-105 saturate-90',
                                        'aspect-[4/5]',
                                        'sm:aspect-[5/4]' => $loop->first && $images->count() % 2 === 1 && $images->count() > 1,
                                    ])
                                >
                            </figure>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="product-title" class="lg:sticky lg:top-24 lg:self-start">
                <div class="flex flex-wrap items-center gap-2">
                    <x-kicker>{{ $product->category->name }}</x-kicker>
                    @if ($soldOut)
                        <x-badge variant="light">{{ __('store.product.sold_out') }}</x-badge>
                    @elseif (filled($product->badge))
                        <x-badge>{{ $product->badge }}</x-badge>
                    @endif
                </div>
                <h1 id="product-title" class="mt-2.5 text-[clamp(2.25rem,5vw,3.75rem)]">{{ $product->name }}</h1>

                <div class="mt-4 text-xl">
                    <span x-show="variant === null">
                        <x-price :amount="$product->fromPrice()" :compare-at="$product->compareAtPrice()" />
                    </span>
                    <span x-show="variant !== null" x-cloak class="inline-flex items-baseline gap-2">
                        <span class="font-bold" x-bind:class="variant?.compare && 'text-accent'" x-text="variant?.price"></span>
                        <s class="text-xs text-ink-subtle" x-show="variant?.compare" x-text="variant?.compare"></s>
                    </span>
                </div>

                {{-- Warna --}}
                <fieldset class="mt-8">
                    <legend class="mb-3 text-xs font-bold tracking-[0.18em] uppercase">
                        {{ __('store.product.color') }}:
                        @foreach ($colors as $color)
                            <span x-show="color === @js($color->id)" @if (! $loop->first) x-cloak @endif class="font-semibold tracking-normal text-ink-muted normal-case">{{ $color->name }}</span>
                        @endforeach
                    </legend>
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($colors as $color)
                            <button
                                type="button"
                                x-on:click="pickColor(@js($color->id))"
                                x-bind:aria-pressed="(color === @js($color->id)).toString()"
                                aria-pressed="{{ $color->id === $defaultColor ? 'true' : 'false' }}"
                                aria-label="{{ $color->name }}"
                                title="{{ $color->name }}"
                                class="size-10 rounded-full border border-ink/40 ring-offset-2 ring-offset-surface transition aria-pressed:ring-2 aria-pressed:ring-ink"
                                style="background-color: {{ $color->hex_code }}"
                            ></button>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Ukuran per warna. Varian stok 0 berlabel Habis dan tidak bisa dipilih. --}}
                <fieldset class="mt-7">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <legend class="text-xs font-bold tracking-[0.18em] uppercase">{{ __('store.product.size') }}</legend>
                        @if ($sizeCharts->isNotEmpty())
                            <button
                                type="button"
                                x-on:click="$refs.sizeGuide.open = true; $refs.sizeGuide.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                class="text-xs font-semibold tracking-[0.12em] text-ink-muted uppercase underline underline-offset-4 hover:text-ink"
                            >{{ __('store.product.size_guide') }}</button>
                        @endif
                    </div>

                    @foreach ($sizesByColor as $colorId => $variants)
                        <div x-show="color === @js($colorId)" @if ($colorId !== $defaultColor) x-cloak @endif class="grid grid-cols-5 gap-2" role="group" aria-label="{{ __('store.product.size') }}">
                            @foreach ($variants as $variant)
                                @if ($variant->isInStock())
                                    <button
                                        type="button"
                                        x-on:click="size = @js($variant->size_id)"
                                        x-bind:aria-pressed="(size === @js($variant->size_id)).toString()"
                                        aria-pressed="false"
                                        data-variant="{{ $variant->sku }}"
                                        class="grid h-12 place-items-center rounded-(--radius-field) border border-line text-sm font-semibold transition-colors hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-surface"
                                    >{{ $variant->size->code }}</button>
                                @else
                                    <button
                                        type="button"
                                        disabled
                                        data-variant="{{ $variant->sku }}"
                                        aria-label="{{ $variant->size->code }}, {{ __('store.product.sold_out') }}"
                                        class="relative grid h-12 cursor-not-allowed place-items-center rounded-(--radius-field) border border-dashed border-line text-sm text-ink-subtle"
                                    >
                                        <span class="line-through">{{ $variant->size->code }}</span>
                                        <span class="absolute -bottom-px left-1/2 -translate-x-1/2 translate-y-1/2 bg-surface px-1 text-[9px] font-bold tracking-[0.12em] uppercase">{{ __('store.product.sold_out') }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach

                    <p class="mt-4 min-h-5 text-[13px] text-ink-muted" aria-live="polite">
                        @if ($soldOut)
                            {{ __('store.product.all_sold_out') }}
                        @else
                            <span x-show="variant === null">{{ __('store.product.choose_size') }}</span>
                            <span
                                x-show="variant !== null"
                                x-cloak
                                x-bind:class="variant && variant.stock <= 5 && 'text-flame'"
                                x-text="variant && (variant.stock <= 5 ? @js(__('store.product.stock_left', ['count' => '__N__'])).replace('__N__', variant.stock) : @js(__('store.product.in_stock')))"
                            ></span>
                        @endif
                    </p>
                </fieldset>

                {{-- Keranjang dibuat di Tahap 4. --}}
                <div class="mt-6">
                    <x-button size="lg" class="w-full" disabled>
                        {{ __('store.product.add_to_cart') }} · {{ __('store.product.coming_soon') }}
                    </x-button>
                    <p class="mt-3 text-[13px] text-ink-muted">{{ __('store.product.cart_soon') }}</p>
                </div>

                <div class="mt-9 border-t border-line">
                    @foreach ([
                        'description' => $product->description,
                        'material' => $product->material,
                        'care' => $product->care_instructions,
                    ] as $section => $text)
                        @if (filled($text))
                            <details class="group border-b border-line" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-bold tracking-[0.18em] uppercase [&::-webkit-details-marker]:hidden">
                                    {{ __('store.product.'.$section) }}
                                    <span class="text-lg leading-none transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                                </summary>
                                <div class="pb-5 text-[15px] leading-relaxed text-ink-muted">
                                    @php($lines = preg_split('/\R/', trim($text)) ?: [])
                                    @if (count($lines) > 1)
                                        <ul class="list-disc space-y-1 pl-5">
                                            @foreach ($lines as $line)
                                                <li>{{ $line }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p>{{ $text }}</p>
                                    @endif
                                </div>
                            </details>
                        @endif
                    @endforeach

                    @if ($sizeCharts->isNotEmpty())
                        <details id="panduan-ukuran" x-ref="sizeGuide" class="group scroll-mt-24 border-b border-line">
                            <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-bold tracking-[0.18em] uppercase [&::-webkit-details-marker]:hidden">
                                {{ __('store.product.size_guide') }}
                                <span class="text-lg leading-none transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <div class="pb-5">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-sm">
                                        <thead class="text-xs tracking-[0.08em] text-ink-muted uppercase">
                                            <tr class="border-b border-line">
                                                <th scope="col" class="py-2 pr-3 font-semibold">{{ __('store.product.size') }}</th>
                                                @foreach ($measurements as $column)
                                                    <th scope="col" class="px-3 py-2 font-semibold">{{ __('store.product.measurements.'.$column) }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($sizeCharts as $row)
                                                <tr class="border-b border-line/60">
                                                    <th scope="row" class="py-2 pr-3 font-bold">{{ $row->size->code }}</th>
                                                    @foreach ($measurements as $column)
                                                        <td class="px-3 py-2 text-ink-muted">{{ $row->{$column} ?? '–' }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <p class="mt-3 text-xs text-ink-subtle">{{ __('store.product.size_guide_note') }}</p>
                            </div>
                        </details>
                    @endif
                </div>
            </section>
        </div>
    </x-container>

    @if ($related->isNotEmpty())
        <section aria-labelledby="related-title" class="border-t border-line py-14 md:py-24">
            <x-container>
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4 md:mb-10">
                    <h2 id="related-title" class="text-[clamp(2.25rem,5vw,4rem)]">{{ __('store.product.related') }}</h2>
                    <a href="{{ route('shop') }}" wire:navigate class="text-xs font-semibold tracking-[0.14em] uppercase underline underline-offset-4 hover:text-accent">{{ __('store.catalog.see_all') }}</a>
                </div>
                <ul class="grid grid-cols-2 gap-x-3 gap-y-6 md:gap-x-5 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <li wire:key="related-{{ $item->id }}"><x-product-card :product="$item" /></li>
                    @endforeach
                </ul>
            </x-container>
        </section>
    @endif
</div>
