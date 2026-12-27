{{--
    Satu isian blok/elemen. $field dari BlockSchema, $path = lokasi di form.content (mis. "title" atau
    "columns.0.elements.2.text"), $label, $linesModel = model teks untuk isian "lines" (khusus level blok).
--}}
@php
    $model = 'form.content.'.$path;
    $value = data_get($form->content, $path);
    $id = 'f-'.str_replace(['.', '_'], '-', $path);
    $required = $field['required'] ?? false;
    $max = $field['max'] ?? 255;
@endphp

<div wire:key="field-{{ $path }}">
    @switch($field['kind'])
        @case('text')
        @case('url')
            <label for="{{ $id }}" class="form-label">{{ $label }}@unless ($required) <span class="tracking-normal normal-case">({{ __('admin.optional') }})</span>@endunless</label>
            <input
                id="{{ $id }}"
                type="text"
                wire:model.live.debounce.700ms="{{ $model }}"
                class="form-input"
                @if ($field['kind'] === 'url') list="site-links" maxlength="500" placeholder="/shop, #shop, https://…" @else maxlength="{{ $max }}" @endif
            >
            @if ($field['kind'] === 'url')<p class="form-help">{{ __('admin.blocks.link_help') }}</p>@endif
            <x-admin.field-error for="{{ $model }}" />
            @break

        @case('textarea')
            <label for="{{ $id }}" class="form-label">{{ $label }}@unless ($required) <span class="tracking-normal normal-case">({{ __('admin.optional') }})</span>@endunless</label>
            <textarea id="{{ $id }}" rows="3" wire:model.live.debounce.700ms="{{ $model }}" maxlength="{{ $max }}" class="form-input"></textarea>
            <x-admin.field-error for="{{ $model }}" />
            @break

        @case('lines')
            <label for="{{ $id }}" class="form-label">{{ $label }}</label>
            <textarea id="{{ $id }}" rows="3" wire:model.live.debounce.700ms="{{ $linesModel }}" class="form-input"></textarea>
            <p class="form-help">{{ __('admin.blocks.lines_help') }}</p>
            <x-admin.field-error for="{{ $linesModel }}" />
            @break

        @case('link')
            <fieldset class="space-y-2">
                <legend class="form-label">{{ $label }}</legend>
                <input type="text" wire:model.live.debounce.700ms="{{ $model }}.label" maxlength="60" class="form-input" placeholder="{{ __('admin.blocks.link_label') }}" aria-label="{{ $label }}: {{ __('admin.blocks.link_label') }}">
                <x-admin.field-error for="{{ $model }}.label" />
                <input type="text" wire:model.live.debounce.700ms="{{ $model }}.href" maxlength="500" list="site-links" class="form-input" placeholder="/shop, #shop, https://…" aria-label="{{ $label }}: {{ __('admin.blocks.link_href') }}">
                <x-admin.field-error for="{{ $model }}.href" />
            </fieldset>
            @break

        @case('select')
            <label for="{{ $id }}" class="form-label">{{ $label }}</label>
            <select id="{{ $id }}" wire:model.live="{{ $model }}" class="form-input">
                @foreach ($field['options'] ?? [] as $option)
                    <option value="{{ $option }}">{{ __('admin.blocks.choices.'.$field['key'].'.'.$option) }}</option>
                @endforeach
            </select>
            <x-admin.field-error for="{{ $model }}" />
            @break

        @case('toggle')
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model.live="{{ $model }}" class="size-4 accent-accent">
                {{ $label }}
            </label>
            @break

        @case('richtext')
            <p class="form-label" id="{{ $id }}-label">{{ $label }}</p>
            <div x-data="richText(@js((string) $value), @js($model))" wire:ignore wire:key="rt-{{ $path }}" class="border border-line bg-surface-deep">
                <div class="flex gap-1 border-b border-line p-1.5" role="toolbar" aria-label="{{ __('admin.blocks.format') }}">
                    <button type="button" x-on:mousedown.prevent="command('bold')" class="min-w-8 px-2 py-1 text-sm font-extrabold hover:bg-ink/10" aria-label="{{ __('admin.blocks.bold') }}">B</button>
                    <button type="button" x-on:mousedown.prevent="command('italic')" class="min-w-8 px-2 py-1 text-sm italic hover:bg-ink/10" aria-label="{{ __('admin.blocks.italic') }}">I</button>
                    <button type="button" x-on:mousedown.prevent="link(@js(__('admin.blocks.link_prompt')))" class="px-2 py-1 text-xs font-bold tracking-[0.1em] uppercase hover:bg-ink/10">{{ __('admin.blocks.add_link') }}</button>
                    <button type="button" x-on:mousedown.prevent="command('unlink')" class="px-2 py-1 text-xs font-bold tracking-[0.1em] uppercase hover:bg-ink/10">{{ __('admin.blocks.remove_link') }}</button>
                </div>
                <div
                    x-ref="editor"
                    contenteditable="true"
                    role="textbox"
                    aria-multiline="true"
                    aria-labelledby="{{ $id }}-label"
                    x-on:input.debounce.700ms="sync()"
                    x-on:blur="sync()"
                    class="min-h-32 space-y-3 px-3 py-2 text-sm focus:outline-none [&_a]:text-flame [&_a]:underline"
                ></div>
            </div>
            <p class="form-help">{{ __('admin.blocks.richtext_help') }}</p>
            <x-admin.field-error for="{{ $model }}" />
            @break

        @case('photo')
            <fieldset>
                <legend class="form-label">{{ $label }}</legend>
                @include('livewire.admin.pages.photo-field', ['path' => $path, 'photo' => $value])
            </fieldset>
            @break

        @case('photos')
            <fieldset class="space-y-4">
                <legend class="form-label">{{ $label }}</legend>
                @foreach ($value as $i => $photo)
                    <div class="space-y-2 border border-line p-3" wire:key="photo-{{ $path }}-{{ $i }}">
                        <div class="flex items-center gap-3 text-[11px] font-bold tracking-[0.1em] uppercase">
                            <span>{{ __('admin.images.photo') }} {{ $i + 1 }}</span>
                            <button type="button" wire:click="moveItem('{{ $path }}', {{ $i }}, -1)" @disabled($loop->first) class="ml-auto text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_up') }}">↑</button>
                            <button type="button" wire:click="moveItem('{{ $path }}', {{ $i }}, 1)" @disabled($loop->last) class="text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_down') }}">↓</button>
                            <button type="button" wire:click="removeItem('{{ $path }}', {{ $i }})" class="text-flame hover:underline">{{ __('admin.blocks.remove') }}</button>
                        </div>
                        @include('livewire.admin.pages.photo-field', ['path' => $path.'.'.$i, 'photo' => $photo])
                    </div>
                @endforeach
                <x-admin.field-error for="{{ $model }}" />
                @if (count($value) < ($field['max_items'] ?? 2))
                    <button type="button" wire:click="addItem('{{ $path }}')" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">+ {{ __('admin.blocks.add_photo') }}</button>
                @endif
            </fieldset>
            @break

        @case('items')
            <fieldset class="space-y-3">
                <legend class="form-label">{{ $label }}</legend>
                @foreach ($value as $i => $item)
                    <div class="space-y-2 border border-line p-3" wire:key="item-{{ $path }}-{{ $i }}">
                        <div class="flex items-center gap-3 text-[11px] font-bold tracking-[0.1em] uppercase">
                            <span>#{{ $i + 1 }}</span>
                            <button type="button" wire:click="moveItem('{{ $path }}', {{ $i }}, -1)" @disabled($loop->first) class="ml-auto text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_up') }}">↑</button>
                            <button type="button" wire:click="moveItem('{{ $path }}', {{ $i }}, 1)" @disabled($loop->last) class="text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_down') }}">↓</button>
                            <button type="button" wire:click="removeItem('{{ $path }}', {{ $i }})" class="text-flame hover:underline">{{ __('admin.blocks.remove') }}</button>
                        </div>
                        @foreach ($field['fields'] ?? [] as $sub)
                            @include('livewire.admin.pages.field', ['field' => $sub, 'path' => $path.'.'.$i.'.'.$sub['key'], 'label' => __('admin.blocks.fields.'.$sub['key']), 'linesModel' => ''])
                        @endforeach
                    </div>
                @endforeach
                <x-admin.field-error for="{{ $model }}" />
                <button type="button" wire:click="addItem('{{ $path }}')" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">+ {{ __('admin.blocks.add_item') }}</button>
            </fieldset>
            @break

        @case('menu')
            @include('livewire.admin.pages.menu-field', ['path' => $path, 'items' => $value, 'label' => $label])
            @break

        @case('link_columns')
            @include('livewire.admin.pages.link-columns-field', ['path' => $path, 'columns' => $value, 'label' => $label])
            @break
    @endswitch
</div>
