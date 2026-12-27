@php
    $products = $data['elementProducts'][$element['id']] ?? collect();
@endphp

<div class="@container">
@if ($products->isEmpty())
    <p class="text-sm text-ink-muted">{{ __('store.catalog.empty_title') }}</p>
@else
    <ul class="grid grid-cols-2 gap-x-3 gap-y-6 @2xl:grid-cols-4 @2xl:gap-x-5 @2xl:gap-y-9">
        @foreach ($products as $product)
            <li><x-product-card :product="$product" /></li>
        @endforeach
    </ul>
@endif
</div>
