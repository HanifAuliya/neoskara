@props(['product'])

<article {{ $attributes->class('group relative') }} data-reveal>
    <div class="relative aspect-[4/5] overflow-hidden bg-surface-raised">
        @if ($product['badge'])
            <x-badge class="absolute top-3 left-3 z-10">{{ $product['badge'] }}</x-badge>
        @elseif ($product['sold_out'])
            <x-badge variant="light" class="absolute top-3 left-3 z-10">{{ __('store.product.sold_out') }}</x-badge>
        @endif

        <img
            src="{{ asset($product['image']) }}"
            alt="{{ $product['image_alt'] }}"
            loading="lazy"
            decoding="async"
            width="720"
            height="900"
            @class([
                'h-full w-full object-cover transition-transform duration-700 ease-brand group-hover:scale-[1.04]',
                'opacity-50' => $product['sold_out'],
            ])
        >

        @if ($product['hover_image'])
            <img
                src="{{ asset($product['hover_image']) }}"
                alt="{{ $product['hover_alt'] }}"
                loading="lazy"
                decoding="async"
                class="absolute inset-0 h-full w-full object-cover opacity-0 transition duration-500 ease-brand group-hover:scale-[1.04] group-hover:opacity-100"
            >
        @endif
    </div>

    <div class="pt-3.5">
        <h3 class="text-[15px] leading-snug font-semibold max-sm:text-sm">
            {{-- Halaman produk dibuat di tahap katalog. --}}
            <a href="#" class="after:absolute after:inset-0 hover:underline">{{ $product['name'] }}</a>
        </h3>
        <p class="mt-0.5 text-[13px] text-ink-muted">{{ $product['color'] }}</p>
        <x-price :amount="$product['price']" :compare-at="$product['compare_at']" class="mt-1.5" />
    </div>
</article>
