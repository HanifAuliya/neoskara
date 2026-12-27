{{-- Item menu navbar: drag untuk mengurutkan, sub-menu opsional. --}}
<fieldset class="space-y-3">
    <legend class="form-label">{{ $label }}</legend>

    <ul wire:sort="sortList" wire:sort:group-id="{{ $path }}" class="space-y-2">
        @foreach ($items as $i => $item)
            <li wire:key="menu-{{ $item['id'] }}" wire:sort:item="{{ $item['id'] }}" class="border border-line bg-surface-deep">
                <div class="flex items-center gap-2 p-2">
                    <span wire:sort:handle class="cursor-grab px-1 text-ink-subtle hover:text-ink" title="{{ __('admin.blocks.drag') }}" aria-hidden="true">⠿</span>
                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $i }}.label" maxlength="40" class="form-input py-1.5" aria-label="{{ __('admin.blocks.link_label') }}" placeholder="{{ __('admin.blocks.link_label') }}">
                    <label class="flex shrink-0 items-center gap-1 text-[11px]" title="{{ __('admin.blocks.visible') }}">
                        <input type="checkbox" wire:model.live="form.content.{{ $path }}.{{ $i }}.visible" class="size-4 accent-accent">
                        <span class="sr-only">{{ __('admin.blocks.visible') }}</span>
                    </label>
                    <button type="button" wire:click="removeItem('{{ $path }}', {{ $i }})" class="shrink-0 px-1 text-flame" aria-label="{{ __('admin.blocks.remove') }}">×</button>
                </div>
                <div class="space-y-2 px-2 pb-2">
                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $i }}.href" maxlength="500" list="site-links" class="form-input py-1.5" aria-label="{{ __('admin.blocks.link_href') }}" placeholder="/shop, #shop, https://…">
                    <x-admin.field-error for="form.content.{{ $path }}.{{ $i }}.label" />
                    <x-admin.field-error for="form.content.{{ $path }}.{{ $i }}.href" />

                    @if ($item['children'] !== [])
                        <ul wire:sort="sortList" wire:sort:group-id="{{ $path }}.{{ $i }}.children" class="space-y-1.5 border-l border-line pl-3">
                            @foreach ($item['children'] as $j => $child)
                                <li wire:key="sub-{{ $child['id'] }}" wire:sort:item="{{ $child['id'] }}" class="flex items-center gap-1.5">
                                    <span wire:sort:handle class="cursor-grab text-ink-subtle" aria-hidden="true">⠿</span>
                                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $i }}.children.{{ $j }}.label" maxlength="40" class="form-input py-1 text-xs" aria-label="{{ __('admin.blocks.sub_label') }}">
                                    <input type="text" wire:model.live.debounce.700ms="form.content.{{ $path }}.{{ $i }}.children.{{ $j }}.href" maxlength="500" list="site-links" class="form-input py-1 text-xs" aria-label="{{ __('admin.blocks.link_href') }}">
                                    <button type="button" wire:click="removeItem('{{ $path }}.{{ $i }}.children', {{ $j }})" class="px-1 text-flame" aria-label="{{ __('admin.blocks.remove') }}">×</button>
                                </li>
                            @endforeach
                        </ul>
                        @error('form.content.'.$path.'.'.$i.'.children.*') <p class="form-error">{{ $message }}</p> @enderror
                    @endif
                    <button type="button" wire:click="addItem('{{ $path }}.{{ $i }}.children')" class="text-[11px] font-bold tracking-[0.1em] text-ink-muted uppercase hover:text-ink">+ {{ __('admin.blocks.add_submenu') }}</button>
                </div>
            </li>
        @endforeach
    </ul>

    <button type="button" wire:click="addItem('{{ $path }}')" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">+ {{ __('admin.blocks.add_menu') }}</button>
    @if ($items === [])
        <p class="form-help">{{ __('admin.blocks.menu_empty') }}</p>
    @endif
</fieldset>
