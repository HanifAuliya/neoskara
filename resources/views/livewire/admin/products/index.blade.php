<div>
    <x-admin.page-header :title="__('admin.products.title')">
        <x-button :href="route('admin.products.create')" size="sm">{{ __('admin.products.create') }}</x-button>
    </x-admin.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-[1fr_auto_auto]">
        <div>
            <label for="product-search" class="sr-only">{{ __('admin.products.search') }}</label>
            <input id="product-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin.products.search') }}" class="form-input">
        </div>
        <div>
            <label for="product-category" class="sr-only">{{ __('admin.products.filter_category') }}</label>
            <select id="product-category" wire:model.live="category" class="form-input">
                <option value="">{{ __('admin.products.filter_category') }}: {{ __('admin.all') }}</option>
                @foreach ($categories as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                    @foreach ($parent->children as $child)
                        <option value="{{ $child->id }}">— {{ $child->name }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div>
            <label for="product-status" class="sr-only">{{ __('admin.products.filter_status') }}</label>
            <select id="product-status" wire:model.live="status" class="form-input">
                <option value="">{{ __('admin.products.filter_status') }}: {{ __('admin.all') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="admin-card relative overflow-x-auto p-0 sm:p-0" wire:loading.class="opacity-60">
        <table class="w-full min-w-[46rem] text-left text-sm">
            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                <tr class="border-b border-line">
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.nav.products') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.products.fields.category') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.products.variants.price') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.products.sections.variants') }}</th>
                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('admin.products.filter_status') }}</th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php($productStatus = \App\Enums\ProductStatus::of($product))
                    <tr wire:key="product-{{ $product->id }}" class="border-b border-line/60 last:border-0">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="size-12 shrink-0 overflow-hidden bg-surface-strong">
                                    @if ($image = $product->primaryImage())
                                        <img src="{{ $image->url() }}" alt="" class="size-full object-cover" style="object-position: {{ $image->focusCss() }}" loading="lazy">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    @if ($product->trashed())
                                        <span class="font-semibold">{{ $product->name }}</span>
                                    @else
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="font-semibold hover:text-flame">{{ $product->name }}</a>
                                    @endif
                                    <p class="truncate text-xs text-ink-subtle">/{{ $product->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-ink-muted">{{ $product->category->name }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Rupiah::format((int) ($product->min_price ?? $product->base_price)) }}</td>
                        <td class="px-4 py-3 text-ink-muted">
                            {{ trans_choice('admin.products.variant_count', $product->variants_count, ['count' => $product->variants_count]) }}
                            <span class="block text-xs">{{ __('admin.products.stock_total', ['count' => (int) $product->total_stock]) }}</span>
                        </td>
                        <td class="px-4 py-3"><x-badge :variant="$productStatus->badgeVariant()">{{ $productStatus->label() }}</x-badge></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @if ($product->trashed())
                                    <x-button size="sm" variant="outline" wire:click="restore({{ $product->id }})">{{ __('admin.restore') }}</x-button>
                                @else
                                    <x-button size="sm" variant="ghost" wire:click="toggleActive({{ $product->id }})">
                                        {{ $product->is_active ? __('admin.products.deactivate') : __('admin.products.activate') }}
                                    </x-button>
                                    <x-button size="sm" variant="outline" :href="route('admin.products.edit', $product->id)">{{ __('admin.edit') }}</x-button>
                                    <x-button size="sm" variant="ghost" class="text-flame" wire:click="delete({{ $product->id }})" wire:confirm="{{ __('admin.confirm_delete', ['name' => $product->name]) }}">{{ __('admin.delete') }}</x-button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-ink-muted">{{ __('admin.products.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $products->links() }}</div>
</div>
