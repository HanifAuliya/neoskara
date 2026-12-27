<div>
    <x-admin.page-header :title="$collection ? $collection->name : __('admin.collections.create')" :back="route('admin.collections.index')">
        @if ($collection)
            <x-button size="sm" variant="ghost" :href="route('collections.show', $collection->slug)" target="_blank" rel="noopener">{{ __('admin.products.view_in_store') }} ↗</x-button>
        @endif
    </x-admin.page-header>

    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]" novalidate>
        <div class="min-w-0 space-y-6">
            <section class="admin-card space-y-5" aria-labelledby="section-collection">
                <h2 id="section-collection" class="admin-heading">{{ __('admin.collections.title') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="collection-name" class="form-label">{{ __('admin.collections.name') }}</label>
                        <input id="collection-name" type="text" wire:model.blur="name" class="form-input" required>
                        <x-admin.field-error for="name" />
                    </div>
                    <div>
                        <label for="collection-slug" class="form-label">{{ __('admin.fields.slug') }}</label>
                        <input id="collection-slug" type="text" wire:model="slug" class="form-input font-mono" required>
                        <p class="form-help">{{ __('admin.fields.slug_help') }}</p>
                        <x-admin.field-error for="slug" />
                    </div>
                </div>
                <div>
                    <label for="collection-description" class="form-label">{{ __('admin.collections.description') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                    <textarea id="collection-description" wire:model="description" rows="4" class="form-input"></textarea>
                    <x-admin.field-error for="description" />
                </div>
                <p class="form-help">{{ __('admin.collections.products_note') }}</p>
            </section>

            <section class="admin-card space-y-5" aria-labelledby="section-banner">
                <h2 id="section-banner" class="admin-heading">{{ __('admin.collections.banner') }}</h2>

                <div>
                    <label for="banner" class="form-label">{{ __('admin.images.choose_files') }}</label>
                    <input id="banner" type="file" wire:model="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:font-bold file:tracking-[0.12em] file:text-surface file:uppercase">
                    <p class="form-help">{{ __('admin.collections.banner_help', ['size' => intdiv($maxBannerKb, 1024)]) }}</p>
                    <p wire:loading wire:target="banner" class="form-help">{{ __('admin.images.uploading') }}</p>
                    <x-admin.field-error for="banner" />
                </div>

                @if ($previewUrl)
                    <x-admin.focus-picker :src="$previewUrl" model="bannerFocus" ratio="aspect-[16/7]" wire:key="banner-focus-{{ md5($previewUrl) }}" />
                    <x-admin.field-error for="bannerFocus" />

                    <div>
                        <label for="banner-alt" class="form-label">{{ __('admin.images.alt') }}</label>
                        <input id="banner-alt" type="text" wire:model="bannerAlt" maxlength="255" class="form-input">
                        <p class="form-help">{{ __('admin.images.alt_help') }}</p>
                        <x-admin.field-error for="bannerAlt" />
                    </div>

                    @if ($collection?->banner_path && ! $banner)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-flame">
                            <input type="checkbox" wire:model.live="removeBanner" class="accent-accent">
                            {{ __('admin.collections.remove_banner') }}
                        </label>
                    @endif
                @elseif ($removeBanner)
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-flame">
                        <input type="checkbox" wire:model.live="removeBanner" class="accent-accent">
                        {{ __('admin.collections.remove_banner') }}
                    </label>
                @endif
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <section class="admin-card space-y-5" aria-labelledby="section-collection-publish">
                <h2 id="section-collection-publish" class="admin-heading">{{ __('admin.products.sections.publish') }}</h2>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isFeatured" class="accent-accent">
                    {{ __('admin.collections.is_featured') }}
                </label>
                <div>
                    <label for="released-at" class="form-label">{{ __('admin.collections.released_at') }}</label>
                    <input id="released-at" type="datetime-local" wire:model="releasedAt" class="form-input">
                    <p class="form-help">{{ __('admin.collections.released_at_help') }}</p>
                    <x-admin.field-error for="releasedAt" />
                </div>
                <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="save,banner">
                    <span wire:loading.remove wire:target="save">{{ __('admin.save') }}</span>
                    <span wire:loading wire:target="save">{{ __('admin.saving') }}</span>
                </x-button>
            </section>
        </aside>
    </form>
</div>
