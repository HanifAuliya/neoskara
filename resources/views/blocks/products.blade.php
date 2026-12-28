@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $categories = $data['categories'];
    $products = $data['products'];
@endphp

<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-16 md:py-28 lg:py-32'), 'aria-labelledby' => $headingId, 'x-data' => "{ active: 'all' }"]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <header class="mb-7 flex flex-wrap items-end justify-between gap-5 md:mb-12" data-reveal>
            <div>
                <x-kicker>{{ $content['kicker'] }}</x-kicker>
                <h2 id="{{ $headingId }}" class="mt-2.5 {{ BlockLayout::title($s, 'text-[clamp(3rem,7vw,6rem)]') }}">{{ $content['title'] }}</h2>
            </div>

            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 [scrollbar-width:none]" role="group" aria-label="{{ __('store.home.filter_label') }}">
                @foreach ([['slug' => 'all', 'name' => __('store.home.filter_all')], ...$categories->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name])->all()] as $category)
                    <button
                        type="button"
                        x-on:click="active = @js($category['slug'])"
                        x-bind:aria-pressed="(active === @js($category['slug'])).toString()"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="min-h-10 flex-none rounded-full border border-line px-4.5 text-xs font-semibold tracking-[0.12em] uppercase transition-colors hover:border-ink aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-surface"
                    >{{ $category['name'] }}</button>
                @endforeach
            </div>
        </header>

        <ul class="grid grid-cols-2 gap-x-3 gap-y-6 md:gap-x-5 md:gap-y-9 lg:grid-cols-4" aria-live="polite">
            @foreach ($products as $product)
                <li x-show="active === 'all' || active === @js($product->category->slug)">
                    <x-product-card :product="$product" style="--reveal-delay: {{ ($loop->index % 4) * 80 }}ms" />
                </li>
            @endforeach
        </ul>

        <div class="mt-9 flex flex-wrap items-center justify-between gap-4 md:mt-12">
            @if (filled($content['note'] ?? null))
                <p class="text-[13px] text-ink-muted">{{ $content['note'] }}</p>
            @endif
            <x-button :href="route('shop')" variant="outline" wire:navigate class="ml-auto">{{ __('store.home.see_all') }} <span aria-hidden="true">→</span></x-button>
        </div>
    </div>
</section>
