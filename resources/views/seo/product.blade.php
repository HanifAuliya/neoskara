{{-- Data terstruktur produk (schema.org Product). Harga dalam rupiah penuh, sama seperti di halaman. --}}
@php
    /** @var \App\Models\Product $product */
    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 500),
        'url' => route('products.show', $product),
        'image' => $product->images->map(fn ($image): string => $image->url())->values()->all(),
        'brand' => ['@type' => 'Brand', 'name' => config('app.name')],
        'category' => $product->category?->name,
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product),
            'priceCurrency' => 'IDR',
            'price' => $product->fromPrice(),
            'availability' => $product->isSoldOut() ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
            'seller' => ['@id' => url('/').'#organization'],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode(array_filter($productSchema, fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
