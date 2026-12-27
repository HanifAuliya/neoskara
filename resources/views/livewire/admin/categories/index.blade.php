<div>
    <x-admin.page-header :title="__('admin.categories.title')" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="admin-card p-0 sm:p-0" aria-label="{{ __('admin.categories.title') }}">
            <x-admin.field-error for="delete" class="px-5 pt-4" />

            @if ($categories->isEmpty())
                <p class="p-6 text-sm text-ink-muted">{{ __('admin.categories.empty') }}</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($categories as $parent)
                        @foreach (collect([$parent])->merge($parent->children) as $category)
                            <li wire:key="category-{{ $category->id }}" @class(['flex flex-wrap items-center gap-3 px-5 py-3', 'pl-10' => $category->parent_id, 'bg-ink/5' => $editingId === $category->id])>
                                <div class="min-w-0 flex-1">
                                    <p @class(['font-semibold', 'text-sm' => $category->parent_id])>
                                        @if ($category->parent_id)<span class="text-ink-subtle" aria-hidden="true">└ </span>@endif{{ $category->name }}
                                    </p>
                                    <p class="text-xs text-ink-subtle">/{{ $category->slug }} · {{ trans_choice('admin.categories.product_count', $category->products_count, ['count' => $category->products_count]) }} · {{ __('admin.fields.sort_order') }} {{ $category->sort_order }}</p>
                                </div>
                                <x-button size="sm" variant="outline" wire:click="edit({{ $category->id }})">{{ __('admin.edit') }}</x-button>
                                <x-button size="sm" variant="ghost" class="text-flame" wire:click="delete({{ $category->id }})" wire:confirm="{{ __('admin.confirm_delete', ['name' => $category->name]) }}">{{ __('admin.delete') }}</x-button>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="admin-card self-start" aria-labelledby="category-form-heading">
            <h2 id="category-form-heading" class="admin-heading mb-5">{{ $editingId ? __('admin.categories.edit') : __('admin.categories.create') }}</h2>

            <form wire:submit="save" class="space-y-4" novalidate>
                <div>
                    <label for="category-name" class="form-label">{{ __('admin.categories.name') }}</label>
                    <input id="category-name" type="text" wire:model.blur="name" class="form-input" required>
                    <x-admin.field-error for="name" />
                </div>
                <div>
                    <label for="category-slug" class="form-label">{{ __('admin.fields.slug') }}</label>
                    <input id="category-slug" type="text" wire:model="slug" class="form-input font-mono" required>
                    <p class="form-help">{{ __('admin.fields.slug_help') }}</p>
                    <x-admin.field-error for="slug" />
                </div>
                <div>
                    <label for="category-parent" class="form-label">{{ __('admin.categories.parent') }}</label>
                    <select id="category-parent" wire:model="parentId" class="form-input">
                        <option value="">{{ __('admin.categories.no_parent') }}</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                        @endforeach
                    </select>
                    <x-admin.field-error for="parentId" />
                </div>
                <div>
                    <label for="category-sort" class="form-label">{{ __('admin.fields.sort_order') }}</label>
                    <input id="category-sort" type="number" min="0" step="1" wire:model="sortOrder" class="form-input">
                    <x-admin.field-error for="sortOrder" />
                </div>

                <div class="flex gap-3">
                    <x-button type="submit" size="sm">{{ __('admin.save') }}</x-button>
                    @if ($editingId)
                        <x-button type="button" size="sm" variant="ghost" wire:click="cancel">{{ __('admin.cancel') }}</x-button>
                    @endif
                </div>
            </form>
        </section>
    </div>
</div>
