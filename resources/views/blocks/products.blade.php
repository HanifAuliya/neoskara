@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $products = $data['products'];
@endphp

<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-14 md:py-24'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <header class="mb-7 md:mb-10" data-reveal>
            <x-kicker>{{ $content['kicker'] }}</x-kicker>
            <h2 id="{{ $headingId }}" class="mt-2 {{ BlockLayout::title($s, 'text-[clamp(1.75rem,3.2vw,2.75rem)]') }}" data-reveal="title" style="--reveal-delay: 120ms">{{ $content['title'] }}</h2>
        </header>

        <ul class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-6 md:gap-y-12">
            @foreach ($products as $product)
                <li>
                    <x-product-card :product="$product" style="--reveal-delay: {{ ($loop->index % 3) * 80 }}ms" />
                </li>
            @endforeach
        </ul>

        <div class="mt-10 flex flex-col items-center gap-4 text-center md:mt-14">
            <x-button :href="route('shop')" variant="light" size="lg" wire:navigate class="min-w-48">{{ __('store.home.see_all') }}</x-button>
            @if (filled($content['note'] ?? null))
                <p class="text-[13px] text-ink-muted">{{ $content['note'] }}</p>
            @endif
        </div>
    </div>
</section>
