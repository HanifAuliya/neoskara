@props(['product'])

@php
    /** @var \App\Models\Product $product */
    $image = $product->primaryImage();
    $hover = $product->hoverImage();
    $soldOut = $product->isSoldOut();
    $url = route('products.show', $product);
@endphp

<article {{ $attributes->class('group relative') }} data-reveal>
    <div class="img-skeleton relative aspect-[4/5] overflow-hidden">
        @if ($soldOut)
            <x-badge variant="light" class="absolute top-3 left-3 z-10">{{ __('store.product.sold_out') }}</x-badge>
        @elseif (filled($product->badge))
            <x-badge class="absolute top-3 left-3 z-10">{{ $product->badge }}</x-badge>
        @endif

        @if ($image)
            <img
                src="{{ $image->url() }}"
                @if ($srcset = \App\Support\PublicImage::srcset($image->path)) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 30vw, (min-width: 768px) 33vw, 50vw" @endif
                alt="{{ $image->alt }}"
                loading="lazy"
                decoding="async"
                width="720"
                height="900"
                style="object-position: {{ $image->focusCss() }}"
                @class([
                    'h-full w-full object-cover transition-transform duration-700 ease-brand group-hover:scale-[1.04]',
                    'opacity-50' => $soldOut,
                ])
            >
        @endif

        @if ($hover)
            <img
                src="{{ $hover->url() }}"
                @if ($hoverSrcset = \App\Support\PublicImage::srcset($hover->path)) srcset="{{ $hoverSrcset }}" sizes="(min-width: 1024px) 30vw, (min-width: 768px) 33vw, 50vw" @endif
                alt=""
                loading="lazy"
                decoding="async"
                style="object-position: {{ $hover->focusCss() }}"
                class="absolute inset-0 h-full w-full object-cover opacity-0 transition duration-500 ease-brand group-hover:scale-[1.04] group-hover:opacity-100"
            >
        @endif
    </div>

    <div class="pt-3.5">
        <h3 class="text-sm leading-snug font-semibold tracking-[0.04em] uppercase max-sm:text-[13px]">
            <a href="{{ $url }}" wire:navigate class="after:absolute after:inset-0 hover:underline">{{ $product->name }}</a>
        </h3>
        <p class="mt-0.5 text-[13px] text-ink-muted">{{ $product->colorLabel() }}</p>
        <x-price :amount="$product->fromPrice()" :compare-at="$product->compareAtPrice()" class="mt-1.5" />
    </div>
</article>
