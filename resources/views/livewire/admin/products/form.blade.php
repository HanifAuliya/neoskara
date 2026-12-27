@php
    $product = $form->product;
    $measurements = \App\Models\SizeChart::MEASUREMENTS;
    $usedColorIds = collect($form->variants)->pluck('color_id')
        ->merge(collect($form->images)->pluck('color_id'))
        ->filter()->map(fn ($id) => (int) $id)->unique();
    $imageGroups = collect($form->images)
        ->map(fn ($image, $index) => ['index' => $index, 'image' => $image])
        ->groupBy(fn ($item) => (string) $item['image']['color_id']);
    $groupOrder = collect([''])->merge($colors->whereIn('id', $usedColorIds->merge($imageGroups->keys()->filter()->map(fn ($id) => (int) $id)))->pluck('id')->map(fn ($id) => (string) $id));
@endphp

<div>
    <x-admin.page-header :title="$product ? $product->name : __('admin.products.create')" :back="route('admin.products.index')">
        @if ($product && \App\Enums\ProductStatus::of($product) === \App\Enums\ProductStatus::Active)
            <x-button size="sm" variant="ghost" :href="route('products.show', $product->slug)" target="_blank" rel="noopener">{{ __('admin.products.view_in_store') }} ↗</x-button>
        @endif
    </x-admin.page-header>

    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]" novalidate>
        <div class="min-w-0 space-y-6">
            {{-- Informasi produk --}}
            <section class="admin-card space-y-5" aria-labelledby="section-info">
                <h2 id="section-info" class="admin-heading">{{ __('admin.products.sections.info') }}</h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="form-label">{{ __('admin.products.fields.name') }}</label>
                        <input id="name" type="text" wire:model.blur="form.name" class="form-input" required @error('form.name') aria-invalid="true" @enderror>
                        <x-admin.field-error for="form.name" />
                    </div>
                    <div>
                        <label for="slug" class="form-label">{{ __('admin.fields.slug') }}</label>
                        <input id="slug" type="text" wire:model="form.slug" class="form-input font-mono" required @error('form.slug') aria-invalid="true" @enderror>
                        <p class="form-help">{{ __('admin.fields.slug_help') }}</p>
                        <x-admin.field-error for="form.slug" />
                    </div>
                    <div>
                        <label for="category" class="form-label">{{ __('admin.products.fields.category') }}</label>
                        <select id="category" wire:model="form.category_id" class="form-input" required @error('form.category_id') aria-invalid="true" @enderror>
                            <option value="">{{ __('admin.products.fields.choose_category') }}</option>
                            @foreach ($categories as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                                @foreach ($parent->children as $child)
                                    <option value="{{ $child->id }}">— {{ $child->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        <x-admin.field-error for="form.category_id" />
                    </div>
                    <div>
                        <label for="badge" class="form-label">{{ __('admin.products.fields.badge') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                        <input id="badge" type="text" wire:model="form.badge" maxlength="40" class="form-input" @error('form.badge') aria-invalid="true" @enderror>
                        <p class="form-help">{{ __('admin.products.fields.badge_help') }}</p>
                        <x-admin.field-error for="form.badge" />
                    </div>
                </div>

                <div>
                    <label for="description" class="form-label">{{ __('admin.products.fields.description') }}</label>
                    <textarea id="description" wire:model="form.description" rows="5" class="form-input" required @error('form.description') aria-invalid="true" @enderror></textarea>
                    <x-admin.field-error for="form.description" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="material" class="form-label">{{ __('admin.products.fields.material') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                        <textarea id="material" wire:model="form.material" rows="3" class="form-input"></textarea>
                        <x-admin.field-error for="form.material" />
                    </div>
                    <div>
                        <label for="care" class="form-label">{{ __('admin.products.fields.care') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                        <textarea id="care" wire:model="form.care_instructions" rows="3" class="form-input"></textarea>
                        <x-admin.field-error for="form.care_instructions" />
                    </div>
                </div>
            </section>

            {{-- Varian --}}
            <section class="admin-card space-y-5" aria-labelledby="section-variants">
                <h2 id="section-variants" class="admin-heading">{{ __('admin.products.sections.variants') }}</h2>

                <div class="grid gap-5 border border-line p-4 lg:grid-cols-[1fr_1fr]">
                    <fieldset>
                        <legend class="form-label">{{ __('admin.products.variants.color') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($colors as $color)
                                <label wire:key="gen-color-{{ $color->id }}" class="inline-flex cursor-pointer items-center gap-2 border border-line px-2.5 py-1.5 text-xs has-checked:border-ink">
                                    <input type="checkbox" wire:model="generateColorIds" value="{{ $color->id }}" class="accent-accent">
                                    <span class="size-3.5 rounded-full border border-ink/30" style="background-color: {{ $color->hex_code }}"></span>
                                    {{ $color->name }}
                                </label>
                            @endforeach
                        </div>
                        <x-admin.field-error for="generateColorIds" />

                        <details class="mt-3" x-data x-on:color-added.window="$el.open = false">
                            <summary class="cursor-pointer text-xs font-bold tracking-[0.12em] text-flame uppercase">+ {{ __('admin.colors.new') }}</summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                <div>
                                    <label for="new-color-name" class="form-label">{{ __('admin.colors.name') }}</label>
                                    <input id="new-color-name" type="text" wire:model.blur="newColorName" x-on:keydown.enter.prevent="$wire.addColor()" class="form-input">
                                    <x-admin.field-error for="newColorName" />
                                </div>
                                <div>
                                    <label for="new-color-slug" class="form-label">{{ __('admin.fields.slug') }}</label>
                                    <input id="new-color-slug" type="text" wire:model="newColorSlug" x-on:keydown.enter.prevent="$wire.addColor()" class="form-input font-mono">
                                    <x-admin.field-error for="newColorSlug" />
                                </div>
                                <div>
                                    <label for="new-color-hex" class="form-label">{{ __('admin.colors.hex') }}</label>
                                    <input id="new-color-hex" type="color" wire:model="newColorHex" class="h-[38px] w-16 cursor-pointer border border-line bg-surface-deep">
                                    <x-admin.field-error for="newColorHex" />
                                </div>
                            </div>
                            <x-button type="button" size="sm" variant="outline" class="mt-3" wire:click="addColor">{{ __('admin.colors.add') }}</x-button>
                        </details>
                    </fieldset>

                    <fieldset>
                        <legend class="form-label">{{ __('admin.products.variants.size') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($sizes as $size)
                                <label wire:key="gen-size-{{ $size->id }}" class="inline-flex cursor-pointer items-center gap-2 border border-line px-2.5 py-1.5 text-xs has-checked:border-ink">
                                    <input type="checkbox" wire:model="generateSizeIds" value="{{ $size->id }}" class="accent-accent">
                                    {{ $size->code }}
                                </label>
                            @endforeach
                        </div>
                        <x-admin.field-error for="generateSizeIds" />
                        <p class="form-help">{{ __('admin.products.variants.generate_help') }}</p>
                        <x-button type="button" size="sm" class="mt-3" wire:click="generateVariants">{{ __('admin.products.variants.generate') }}</x-button>
                    </fieldset>
                </div>

                <x-admin.field-error for="form.variants" />

                @if ($form->variants === [])
                    <p class="text-sm text-ink-muted">{{ __('admin.products.variants.empty') }}</p>
                @else
                    <div class="relative overflow-x-auto">
                        <table class="w-full min-w-[56rem] text-left text-sm">
                            <thead class="text-[11px] tracking-[0.12em] text-ink-muted uppercase">
                                <tr class="border-b border-line">
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.color') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.size') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.sku') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.price') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.compare_at') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.stock') }}</th>
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.weight') }}</th>
                                    <th scope="col" class="py-2"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($form->variants as $i => $variant)
                                    <tr wire:key="variant-{{ $variant['id'] ?? 'new' }}-{{ $i }}" class="border-b border-line/60 align-top">
                                        <td class="py-2 pr-2">
                                            @if ($variant['id'])
                                                <span class="inline-flex items-center gap-2 py-2" title="{{ __('admin.products.variants.locked') }}">
                                                    <span class="size-3.5 rounded-full border border-ink/30" style="background-color: {{ $colorsById[$variant['color_id']]->hex_code ?? '#000' }}"></span>
                                                    {{ $colorsById[$variant['color_id']]->name ?? '?' }}
                                                </span>
                                            @else
                                                <label class="sr-only" for="v-{{ $i }}-color">{{ __('admin.products.variants.color') }}</label>
                                                <select id="v-{{ $i }}-color" wire:model="form.variants.{{ $i }}.color_id" class="form-input w-32">
                                                    <option value="">{{ __('admin.products.variants.choose') }}</option>
                                                    @foreach ($colors as $color)
                                                        <option value="{{ $color->id }}">{{ $color->name }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            <x-admin.field-error for="form.variants.{{ $i }}.color_id" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            @if ($variant['id'])
                                                <span class="inline-block py-2 font-bold">{{ $sizesById[$variant['size_id']]->code ?? '?' }}</span>
                                            @else
                                                <label class="sr-only" for="v-{{ $i }}-size">{{ __('admin.products.variants.size') }}</label>
                                                <select id="v-{{ $i }}-size" wire:model="form.variants.{{ $i }}.size_id" class="form-input w-24">
                                                    <option value="">{{ __('admin.products.variants.choose') }}</option>
                                                    @foreach ($sizes as $size)
                                                        <option value="{{ $size->id }}">{{ $size->code }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            <x-admin.field-error for="form.variants.{{ $i }}.size_id" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            <label class="sr-only" for="v-{{ $i }}-sku">{{ __('admin.products.variants.sku') }}</label>
                                            <input id="v-{{ $i }}-sku" type="text" wire:model="form.variants.{{ $i }}.sku" class="form-input w-56 font-mono text-xs uppercase">
                                            <x-admin.field-error for="form.variants.{{ $i }}.sku" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            <label class="sr-only" for="v-{{ $i }}-price">{{ __('admin.products.variants.price') }}</label>
                                            <input id="v-{{ $i }}-price" type="number" min="0" step="1" inputmode="numeric" wire:model="form.variants.{{ $i }}.price" class="form-input w-32">
                                            <x-admin.field-error for="form.variants.{{ $i }}.price" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            <label class="sr-only" for="v-{{ $i }}-compare">{{ __('admin.products.variants.compare_at') }}</label>
                                            <input id="v-{{ $i }}-compare" type="number" min="0" step="1" inputmode="numeric" wire:model="form.variants.{{ $i }}.compare_at_price" class="form-input w-32">
                                            <x-admin.field-error for="form.variants.{{ $i }}.compare_at_price" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            <label class="sr-only" for="v-{{ $i }}-stock">{{ __('admin.products.variants.stock') }}</label>
                                            <input id="v-{{ $i }}-stock" type="number" min="0" step="1" inputmode="numeric" wire:model="form.variants.{{ $i }}.stock" class="form-input w-20">
                                            <x-admin.field-error for="form.variants.{{ $i }}.stock" />
                                        </td>
                                        <td class="py-2 pr-2">
                                            <label class="sr-only" for="v-{{ $i }}-weight">{{ __('admin.products.variants.weight') }}</label>
                                            <input id="v-{{ $i }}-weight" type="number" min="0" step="1" inputmode="numeric" wire:model="form.variants.{{ $i }}.weight_grams" class="form-input w-24">
                                            <x-admin.field-error for="form.variants.{{ $i }}.weight_grams" />
                                        </td>
                                        <td class="py-2 text-right">
                                            <button type="button" wire:click="removeVariant({{ $i }})" class="inline-grid size-9 place-items-center rounded-full text-flame hover:bg-ink/10" aria-label="{{ __('admin.products.variants.remove') }}">
                                                <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <x-button type="button" size="sm" variant="ghost" wire:click="addVariant">+ {{ __('admin.products.variants.add_row') }}</x-button>
            </section>

            {{-- Foto per warna --}}
            <section class="admin-card space-y-5" aria-labelledby="section-photos">
                <h2 id="section-photos" class="admin-heading">{{ __('admin.products.sections.photos') }}</h2>

                @if (! $product)
                    <p class="text-sm text-ink-muted">{{ __('admin.products.save_first') }}</p>
                @else
                    <div class="grid gap-4 border border-line p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end">
                        <div>
                            <label for="photos" class="form-label">{{ __('admin.images.choose_files') }}</label>
                            <input id="photos" type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:font-bold file:tracking-[0.12em] file:text-surface file:uppercase">
                            <p class="form-help">{{ __('admin.images.upload_help', ['size' => intdiv($maxPhotoKb, 1024), 'count' => \App\Livewire\Admin\Products\Form::MAX_PHOTOS_PER_UPLOAD]) }}</p>
                            <x-admin.field-error for="photos" />
                            @foreach (array_keys($photos) as $key)
                                <x-admin.field-error for="photos.{{ $key }}" />
                            @endforeach
                        </div>
                        <div>
                            <label for="photo-color" class="form-label">{{ __('admin.images.color') }}</label>
                            <select id="photo-color" wire:model="photoColorId" class="form-input">
                                <option value="">{{ __('admin.images.all_colors') }}</option>
                                @foreach ($colors as $color)
                                    <option value="{{ $color->id }}">{{ $color->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-button type="button" size="sm" wire:click="uploadPhotos" wire:loading.attr="disabled" wire:target="photos,uploadPhotos">
                            <span wire:loading.remove wire:target="photos,uploadPhotos">{{ __('admin.images.upload') }}</span>
                            <span wire:loading wire:target="photos,uploadPhotos">{{ __('admin.images.uploading') }}</span>
                        </x-button>
                    </div>

                    <p class="form-help">{{ __('admin.images.order_note') }}</p>

                    @if ($form->images === [])
                        <p class="text-sm text-ink-muted">{{ __('admin.images.empty') }}</p>
                    @endif

                    @foreach ($groupOrder as $groupKey)
                        @continue(! $imageGroups->has($groupKey))
                        <div class="space-y-3" wire:key="image-group-{{ $groupKey === '' ? 'all' : $groupKey }}">
                            <h3 class="flex items-center gap-2 text-xs font-bold tracking-[0.14em] uppercase">
                                @if ($groupKey !== '' && isset($colorsById[(int) $groupKey]))
                                    <span class="size-3.5 rounded-full border border-ink/30" style="background-color: {{ $colorsById[(int) $groupKey]->hex_code }}"></span>
                                    {{ $colorsById[(int) $groupKey]->name }}
                                @else
                                    {{ __('admin.images.no_color_group') }}
                                @endif
                            </h3>

                            <ul class="grid gap-4 lg:grid-cols-2">
                                @foreach ($imageGroups[$groupKey] as $position => $item)
                                    @php($i = $item['index'])
                                    @php($image = $item['image'])
                                    <li wire:key="image-{{ $image['id'] }}-{{ $i }}" class="space-y-3 border border-line p-3">
                                        <x-admin.focus-picker :src="$image['url']" model="form.images.{{ $i }}.focus" />

                                        <div class="grid gap-3 sm:grid-cols-[1fr_10rem]">
                                            <div>
                                                <label for="img-{{ $i }}-alt" class="form-label">{{ __('admin.images.alt') }}</label>
                                                <input id="img-{{ $i }}-alt" type="text" wire:model="form.images.{{ $i }}.alt" class="form-input" maxlength="255">
                                                <x-admin.field-error for="form.images.{{ $i }}.alt" />
                                            </div>
                                            <div>
                                                <label for="img-{{ $i }}-color" class="form-label">{{ __('admin.images.color') }}</label>
                                                <select id="img-{{ $i }}-color" wire:model="form.images.{{ $i }}.color_id" class="form-input">
                                                    <option value="">{{ __('admin.images.all_colors') }}</option>
                                                    @foreach ($colors as $color)
                                                        <option value="{{ $color->id }}">{{ $color->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <x-admin.field-error for="form.images.{{ $i }}.focus" />

                                        <div class="flex items-center gap-2">
                                            <x-button type="button" size="sm" variant="ghost" wire:click="moveImage({{ $i }}, -1)" :disabled="$position === 0" aria-label="{{ __('admin.images.move_up') }}">←</x-button>
                                            <x-button type="button" size="sm" variant="ghost" wire:click="moveImage({{ $i }}, 1)" :disabled="$position === $imageGroups[$groupKey]->count() - 1" aria-label="{{ __('admin.images.move_down') }}">→</x-button>
                                            <x-button type="button" size="sm" variant="ghost" class="ml-auto text-flame" wire:click="deleteImage({{ $i }})" wire:confirm="{{ __('admin.images.confirm_delete') }}">{{ __('admin.images.delete') }}</x-button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                @endif
            </section>

            {{-- Size chart --}}
            <section class="admin-card space-y-4" aria-labelledby="section-size-chart">
                <h2 id="section-size-chart" class="admin-heading">{{ __('admin.products.sections.size_chart') }}</h2>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" wire:model.live="form.custom_size_chart" class="accent-accent">
                    {{ __('admin.products.size_chart.custom') }}
                </label>
                <p class="form-help">{{ __('admin.products.size_chart.help') }}</p>

                @if ($form->custom_size_chart)
                    <div class="relative overflow-x-auto">
                        <table class="w-full min-w-[32rem] text-left text-sm">
                            <thead class="text-[11px] tracking-[0.12em] text-ink-muted uppercase">
                                <tr class="border-b border-line">
                                    <th scope="col" class="py-2 pr-2 font-semibold">{{ __('admin.products.variants.size') }}</th>
                                    @foreach ($measurements as $column)
                                        <th scope="col" class="py-2 pr-2 font-semibold">{{ __('store.product.measurements.'.$column) }} (cm)</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($form->size_chart as $r => $row)
                                    <tr wire:key="size-chart-{{ $row['size_id'] }}" class="border-b border-line/60 align-top">
                                        <th scope="row" class="py-2 pr-2 font-bold">{{ $row['code'] }}</th>
                                        @foreach ($measurements as $column)
                                            <td class="py-2 pr-2">
                                                <label class="sr-only" for="sc-{{ $r }}-{{ $column }}">{{ $row['code'] }} {{ __('store.product.measurements.'.$column) }}</label>
                                                <input id="sc-{{ $r }}-{{ $column }}" type="number" min="1" max="500" step="1" inputmode="numeric" wire:model="form.size_chart.{{ $r }}.{{ $column }}" class="form-input w-24">
                                                <x-admin.field-error for="form.size_chart.{{ $r }}.{{ $column }}" />
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Kolom samping: status tampil, harga dasar, koleksi, simpan --}}
        <aside class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <section class="admin-card space-y-5" aria-labelledby="section-publish">
                <h2 id="section-publish" class="admin-heading">{{ __('admin.products.sections.publish') }}</h2>

                <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="form.is_active" class="accent-accent">
                    {{ __('admin.products.fields.is_active') }}
                </label>

                <div>
                    <label for="published-at" class="form-label">{{ __('admin.products.fields.published_at') }}</label>
                    <input id="published-at" type="datetime-local" wire:model="form.published_at" class="form-input" @error('form.published_at') aria-invalid="true" @enderror>
                    <p class="form-help">{{ __('admin.products.fields.published_at_help') }}</p>
                    <x-admin.field-error for="form.published_at" />
                </div>

                <div>
                    <label for="base-price" class="form-label">{{ __('admin.products.fields.base_price') }}</label>
                    <input id="base-price" type="number" min="0" step="1" inputmode="numeric" wire:model="form.base_price" class="form-input" required @error('form.base_price') aria-invalid="true" @enderror>
                    <p class="form-help">{{ __('admin.products.fields.base_price_help') }}</p>
                    <x-admin.field-error for="form.base_price" />
                </div>

                <fieldset>
                    <legend class="form-label">{{ __('admin.products.fields.collections') }}</legend>
                    <div class="space-y-2">
                        @forelse ($collections as $collection)
                            <label wire:key="collection-{{ $collection->id }}" class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="form.collection_ids" value="{{ $collection->id }}" class="accent-accent">
                                {{ $collection->name }}
                            </label>
                        @empty
                            <p class="text-sm text-ink-muted">{{ __('admin.none') }}</p>
                        @endforelse
                    </div>
                    <x-admin.field-error for="form.collection_ids" />
                </fieldset>

                <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">{{ __('admin.save') }}</span>
                    <span wire:loading wire:target="save">{{ __('admin.saving') }}</span>
                </x-button>

                @if ($errors->isNotEmpty())
                    <p class="form-error" role="alert">{{ __('admin.products.has_errors') }}</p>
                @endif
            </section>
        </aside>
    </form>
</div>
