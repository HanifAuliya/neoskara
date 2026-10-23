@props(['product'])

<article {{ $attributes->class('group relative flex flex-col') }}>
    <div class="relative aspect-[3/4] overflow-hidden bg-surface-muted">
        <img
            src="{{ asset($product['image']) }}"
            alt="{{ __('store.product.image_alt', ['name' => $product['name']]) }}"
            loading="lazy"
            width="600"
            height="800"
            @class(['h-full w-full object-cover transition-transform duration-300 group-hover:scale-105', 'opacity-60' => $product['sold_out']])
        >
        <div class="absolute left-2 top-2 flex gap-1">
            @if ($product['sold_out'])
                <x-badge variant="dark">{{ __('store.product.sold_out') }}</x-badge>
            @elseif ($product['is_new'])
                <x-badge variant="outline">{{ __('store.product.new') }}</x-badge>
            @endif
        </div>
    </div>

    <div class="mt-3 flex flex-col gap-1">
        <p class="text-xs text-ink-muted">{{ $product['category'] }}</p>
        <h3 class="text-sm font-medium">
            <a href="#" class="after:absolute after:inset-0 hover:underline">
                {{ $product['name'] }}
            </a>
        </h3>
        <x-price :amount="$product['price']" :compare-at="$product['compare_at']" class="text-sm" />
        <p class="text-xs text-ink-subtle">{{ __('store.product.colors', ['count' => $product['colors']]) }}</p>
    </div>
</article>
