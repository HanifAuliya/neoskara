<div>
    <x-admin.page-header :title="__('admin.dashboard.greeting', ['name' => auth()->user()->name])">
        <x-button :href="route('admin.products.create')" size="sm">{{ __('admin.dashboard.new_product') }}</x-button>
        <x-button :href="route('admin.collections.create')" size="sm" variant="outline">{{ __('admin.dashboard.new_collection') }}</x-button>
    </x-admin.page-header>

    @php
        $tiles = [
            ['label' => __('admin.dashboard.products'), 'value' => $stats['products'], 'href' => route('admin.products.index')],
            ['label' => __('admin.dashboard.active'), 'value' => $stats['active'], 'href' => route('admin.products.index', ['status' => 'aktif'])],
            ['label' => __('admin.dashboard.hidden'), 'value' => $stats['hidden'], 'href' => route('admin.products.index', ['status' => 'nonaktif'])],
            ['label' => __('admin.dashboard.sold_out_variants'), 'value' => $stats['sold_out_variants'], 'href' => null],
            ['label' => __('admin.dashboard.low_stock_variants'), 'value' => $stats['low_stock_variants'], 'href' => null],
            ['label' => __('admin.dashboard.categories'), 'value' => $stats['categories'], 'href' => route('admin.categories.index')],
            ['label' => __('admin.dashboard.collections'), 'value' => $stats['collections'], 'href' => route('admin.collections.index')],
        ];
    @endphp

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
        @foreach ($tiles as $tile)
            <div class="admin-card relative">
                <dt class="text-[11px] font-bold tracking-[0.14em] text-ink-muted uppercase">{{ $tile['label'] }}</dt>
                <dd class="mt-2 text-3xl font-extrabold font-condensed">
                    @if ($tile['href'])
                        <a href="{{ $tile['href'] }}" class="after:absolute after:inset-0 hover:text-flame">{{ $tile['value'] }}</a>
                    @else
                        {{ $tile['value'] }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    <section class="admin-card mt-8" aria-labelledby="low-stock-heading">
        <h2 id="low-stock-heading" class="admin-heading mb-4">{{ __('admin.dashboard.low_stock', ['count' => \App\Actions\Admin\GetDashboardStats::LOW_STOCK]) }}</h2>

        @if ($stats['low_stock']->isEmpty())
            <p class="text-sm text-ink-muted">{{ __('admin.dashboard.low_stock_empty') }}</p>
        @else
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                        <tr class="border-b border-line">
                            <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.nav.products') }}</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.products.variants.color') }}</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.products.variants.size') }}</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.products.variants.sku') }}</th>
                            <th scope="col" class="py-2 font-semibold">{{ __('admin.products.variants.stock') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['low_stock'] as $variant)
                            <tr class="border-b border-line/60">
                                <td class="py-2 pr-4"><a href="{{ route('admin.products.edit', $variant->product_id) }}" class="font-semibold hover:text-flame">{{ $variant->product->name }}</a></td>
                                <td class="py-2 pr-4">{{ $variant->color->name }}</td>
                                <td class="py-2 pr-4">{{ $variant->size->code }}</td>
                                <td class="py-2 pr-4 font-mono text-xs text-ink-muted">{{ $variant->sku }}</td>
                                <td @class(['py-2 font-bold', 'text-flame' => $variant->stock === 0])>{{ $variant->stock }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
