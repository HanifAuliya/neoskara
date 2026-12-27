{{-- Kolom tautan footer: tambah/hapus/urutkan kolom dan tautan; item "kategori" berisi daftar kategori otomatis. --}}
<fieldset class="space-y-3">
    <legend class="form-label">{{ $label }}</legend>

    <ul wire:sort="sortList" wire:sort:group-id="{{ $path }}" class="space-y-3">
        @foreach ($columns as $c => $column)
            <li wire:key="lcol-{{ $column['id'] }}" wire:sort:item="{{ $column['id'] }}" class="space-y-2 border border-line bg-surface-deep p-2.5">
                <div class="flex items-center gap-2">
                    <span wire:sort:handle class="cursor-grab px-1 text-ink-subtle hover:text-ink" title="{{ __('admin.blocks.drag') }}" aria-hidden="true">⠿</span>
                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $c }}.title" maxlength="40" class="form-input py-1.5 font-bold" aria-label="{{ __('admin.blocks.column_title') }}" placeholder="{{ __('admin.blocks.column_title') }}">
                    <button type="button" wire:click="removeItem('{{ $path }}', {{ $c }})" wire:confirm="{{ __('admin.blocks.remove_column_confirm') }}" class="shrink-0 px-1 text-flame" aria-label="{{ __('admin.blocks.remove_column') }}">×</button>
                </div>

                <ul wire:sort="sortList" wire:sort:group-id="{{ $path }}.{{ $c }}.links" class="space-y-1.5 pl-5">
                    @foreach ($column['links'] as $l => $link)
                        <li wire:key="link-{{ $link['id'] }}" wire:sort:item="{{ $link['id'] }}" class="space-y-1">
                            <div class="flex items-center gap-1.5">
                                <span wire:sort:handle class="cursor-grab text-ink-subtle" aria-hidden="true">⠿</span>
                                @if ($link['kind'] === 'categories')
                                    <span class="flex-1 border border-dashed border-line px-2 py-1 text-xs text-ink-muted">{{ __('admin.blocks.categories_item') }}</span>
                                @else
                                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $c }}.links.{{ $l }}.label" maxlength="60" class="form-input py-1 text-xs" aria-label="{{ __('admin.blocks.link_label') }}">
                                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $c }}.links.{{ $l }}.href" maxlength="500" list="site-links" class="form-input py-1 text-xs" aria-label="{{ __('admin.blocks.link_href') }}">
                                    <label class="shrink-0 text-[10px]" title="{{ __('admin.blocks.new_tab') }}">
                                        <input type="checkbox" wire:model.live="form.content.{{ $path }}.{{ $c }}.links.{{ $l }}.new_tab" class="size-3.5 accent-accent">
                                        <span class="sr-only">{{ __('admin.blocks.new_tab') }}</span>↗
                                    </label>
                                @endif
                                <button type="button" wire:click="removeItem('{{ $path }}.{{ $c }}.links', {{ $l }})" class="px-1 text-flame" aria-label="{{ __('admin.blocks.remove') }}">×</button>
                            </div>
                            <x-admin.field-error for="form.content.{{ $path }}.{{ $c }}.links.{{ $l }}.label" />
                            <x-admin.field-error for="form.content.{{ $path }}.{{ $c }}.links.{{ $l }}.href" />
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-wrap gap-3 pl-5">
                    <button type="button" wire:click="addItem('{{ $path }}.{{ $c }}.links')" class="text-[11px] font-bold tracking-[0.1em] text-ink-muted uppercase hover:text-ink">+ {{ __('admin.blocks.add_link_item') }}</button>
                    <button type="button" wire:click="addCategoriesLink({{ $c }})" class="text-[11px] font-bold tracking-[0.1em] text-ink-muted uppercase hover:text-ink">+ {{ __('admin.blocks.add_categories') }}</button>
                </div>
            </li>
        @endforeach
    </ul>

    <button type="button" wire:click="addItem('{{ $path }}')" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">+ {{ __('admin.blocks.add_column') }}</button>
</fieldset>
