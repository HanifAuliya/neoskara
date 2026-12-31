@php
    use App\Support\BlockLayout;
    use App\Support\PublicImage;

    $content = $block['content'];
    $s = $block['settings'];
    /** @var \App\Models\Collection|null $collection */
    $collection = $data['lookbooks'][$block['id']] ?? null;
    $products = $collection?->products ?? collect();
    $cta = $content['cta'];
    $minPrice = $products->map(fn (\App\Models\Product $product): int => $product->fromPrice())->min();
    $pad = fn (int $number): string => str_pad((string) $number, 2, '0', STR_PAD_LEFT);
@endphp

{{--
    Lookbook bergaya majalah dari satu koleksi. Tiap produk = satu "bab": foto model besar, foto produk (latar putih
    seperti katalog cetak), harga, dan foto lain. Urutan dan isi mengikuti koleksi, jadi produk baru otomatis ikut.
    Dua foto pertama produk dianggap foto produk (depan/belakang), sisanya foto model.
--}}
<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'pt-14 pb-20 md:pt-24 md:pb-32', 'tone-dark bg-surface'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <header class="grid gap-10 border-b border-line pb-12 md:pb-20 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                @if (filled($content['kicker']))
                    <p class="hero-intro text-xs font-bold tracking-[0.24em] text-accent uppercase" style="--intro-delay: 80ms">{{ $content['kicker'] }}</p>
                @endif
                <h1 id="{{ $headingId }}" class="hero-intro mt-4 {{ BlockLayout::title($s, 'text-[clamp(3.25rem,11vw,10rem)]') }} leading-[0.86]" style="--intro-delay: 160ms">{{ $content['title'] }}</h1>
            </div>
            <div class="hero-intro lg:col-span-4" style="--intro-delay: 300ms">
                @if (filled($content['lead']))
                    <p class="max-w-md text-base leading-relaxed text-ink-muted md:text-lg">{{ $content['lead'] }}</p>
                @endif
                @if ($products->isNotEmpty())
                    <p class="mt-6 flex flex-wrap gap-x-6 gap-y-1 text-xs font-bold tracking-[0.18em] uppercase">
                        <span>{{ __('store.lookbook.pieces', ['count' => $products->count()]) }}</span>
                        @if ($minPrice !== null)
                            <span class="text-ink-muted">{{ __('store.lookbook.from') }} <x-price :amount="$minPrice" /></span>
                        @endif
                    </p>
                @endif
            </div>
        </header>

        @if ($products->isEmpty())
            @if ($editing)
                <p class="mt-10 border border-line p-6 text-sm text-ink-muted">{{ __('store.lookbook.empty', ['slug' => $content['collection']]) }}</p>
            @endif
        @else
            <nav aria-label="{{ __('store.lookbook.index') }}" class="border-b border-line py-8 md:py-10" data-reveal>
                <p class="mb-4 text-[11px] font-bold tracking-[0.24em] text-ink-muted uppercase">{{ __('store.lookbook.index') }}</p>
                <ol class="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <li>
                            <a href="#look-{{ $product->slug }}" class="group flex items-baseline gap-4 border-b border-line/60 py-2.5 text-sm font-semibold tracking-[0.06em] uppercase">
                                <span class="w-6 shrink-0 text-xs text-accent tabular-nums">{{ $pad($loop->iteration) }}</span>
                                <span class="transition-transform duration-300 ease-brand group-hover:translate-x-1.5">{{ $product->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            @foreach ($products as $product)
                @php
                    $images = $product->images->values();
                    $shots = $images->count() > 2 ? $images->take(2) : $images->take(1);
                    $looks = $images->count() > 2 ? $images->slice(2)->values() : $images->slice(1)->values();
                    $hero = $looks->first() ?? $images->first();
                    $extra = $looks->slice(1)->take(4)->values();
                    $packshot = $shots->first();
                    $reverse = $loop->even;
                    $url = route('products.show', $product);
                @endphp
                <article id="look-{{ $product->slug }}" class="scroll-mt-32 border-b border-line py-14 md:py-24" aria-labelledby="look-{{ $product->slug }}-title">
                    <div class="grid gap-8 lg:grid-cols-12 lg:gap-12">
                        @if ($hero)
                            <figure @class(['img-skeleton relative m-0 overflow-hidden lg:col-span-7', 'lg:order-2' => $reverse]) data-reveal="photo">
                                <img
                                    src="{{ $hero->url() }}"
                                    @if ($srcset = PublicImage::srcset($hero->path)) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 55vw, 100vw" @endif
                                    alt="{{ $hero->alt }}"
                                    loading="lazy"
                                    decoding="async"
                                    style="object-position: {{ $hero->focusCss() }}"
                                    class="block aspect-[4/5] w-full object-cover"
                                >
                                <span class="font-condensed pointer-events-none absolute bottom-3 left-4 text-[clamp(4rem,10vw,8rem)] leading-none font-extrabold text-white/85 mix-blend-difference" aria-hidden="true">{{ $pad($loop->iteration) }}</span>
                            </figure>
                        @endif

                        <div @class(['flex flex-col lg:col-span-5', 'lg:order-1' => $reverse])>
                            <div class="lg:sticky lg:top-36">
                                <p class="text-xs font-bold tracking-[0.24em] text-accent uppercase" data-reveal>{{ $pad($loop->iteration) }} / {{ $pad($loop->count) }}</p>
                                <h2 id="look-{{ $product->slug }}-title" class="mt-3 text-[clamp(1.75rem,3.4vw,3rem)] leading-[0.95]" data-reveal="title" style="--reveal-delay: 80ms">{{ $product->name }}</h2>
                                <p class="mt-3 flex items-baseline gap-3 text-sm text-ink-muted" data-reveal style="--reveal-delay: 140ms">
                                    <span>{{ $product->colorLabel() }}</span>
                                    <span aria-hidden="true">·</span>
                                    <x-price :amount="$product->fromPrice()" :compare-at="$product->compareAtPrice()" class="text-ink" />
                                </p>

                                @if ($packshot && $packshot->isNot($hero))
                                    <a href="{{ $url }}" wire:navigate class="group mt-8 block" data-reveal style="--reveal-delay: 200ms">
                                        <span class="sr-only">{{ __('store.lookbook.product_shot') }}: {{ $product->name }}</span>
                                        <span @class(['img-skeleton tone-light relative block overflow-hidden bg-white', 'grid grid-cols-2' => $shots->count() > 1])>
                                            @foreach ($shots as $shot)
                                                <img
                                                    src="{{ $shot->url() }}"
                                                    @if ($srcset = PublicImage::srcset($shot->path)) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 20vw, 50vw" @endif
                                                    alt="{{ $shot->alt }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="block aspect-[4/5] w-full object-contain p-3 transition-transform duration-700 ease-brand group-hover:scale-[1.04]"
                                                >
                                            @endforeach
                                        </span>
                                    </a>
                                @endif

                                <div class="mt-8" data-reveal style="--reveal-delay: 240ms">
                                    <x-button :href="$url" variant="outline" class="border-ink/80" wire:navigate>{{ __('store.lookbook.view_product') }} <span aria-hidden="true">→</span></x-button>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($extra->isNotEmpty())
                        <ul @class(['mt-4 grid gap-2 md:mt-6 md:gap-3', 'grid-cols-2 md:grid-cols-4' => $extra->count() >= 3, 'grid-cols-2' => $extra->count() < 3]) aria-label="{{ __('store.lookbook.more_looks') }}: {{ $product->name }}">
                            @foreach ($extra as $look)
                                <li class="img-skeleton overflow-hidden" data-reveal="photo" style="--reveal-delay: {{ $loop->index * 90 }}ms">
                                    <img
                                        src="{{ $look->url() }}"
                                        @if ($srcset = PublicImage::srcset($look->path)) srcset="{{ $srcset }}" sizes="(min-width: 768px) 25vw, 50vw" @endif
                                        alt="{{ $look->alt }}"
                                        loading="lazy"
                                        decoding="async"
                                        style="object-position: {{ $look->focusCss() }}"
                                        class="block aspect-[4/5] w-full object-cover"
                                    >
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach

            @if (filled($cta['label']) && filled($cta['href']))
                <div class="pt-14 text-center md:pt-20" data-reveal>
                    <x-button :href="$cta['href']" size="lg" class="min-w-56">{{ $cta['label'] }}</x-button>
                </div>
            @endif
        @endif
    </div>
</section>
