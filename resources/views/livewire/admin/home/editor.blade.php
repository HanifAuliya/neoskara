<div>
    <x-admin.page-header :title="__('admin.home.title')">
        <x-button size="sm" variant="ghost" :href="route('home')" target="_blank" rel="noopener">{{ __('admin.home.preview') }} ↗</x-button>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Daftar blok --}}
        <aside class="space-y-4 xl:sticky xl:top-6 xl:self-start">
            <section class="admin-card p-0 sm:p-0" aria-labelledby="blocks-heading">
                <div class="border-b border-line px-5 py-4">
                    <h2 id="blocks-heading" class="admin-heading">{{ __('admin.home.blocks') }}</h2>
                    <p class="form-help">{{ __('admin.home.blocks_help') }}</p>
                </div>

                @if ($blocks->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-muted">{{ __('admin.home.empty') }}</p>
                @else
                    <ol class="divide-y divide-line">
                        @foreach ($blocks as $block)
                            <li wire:key="block-{{ $block->id }}" @class(['flex items-center gap-2 px-3 py-2', 'bg-ink/5' => $block->id === $selectedId])>
                                <div class="flex flex-col">
                                    <button type="button" wire:click="moveBlock({{ $block->id }}, -1)" @disabled($loop->first) class="px-1.5 text-xs text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.home.move_up') }}">▲</button>
                                    <button type="button" wire:click="moveBlock({{ $block->id }}, 1)" @disabled($loop->last) class="px-1.5 text-xs text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.home.move_down') }}">▼</button>
                                </div>
                                <button type="button" wire:click="select({{ $block->id }})" @if ($block->id === $selectedId) aria-current="true" @endif class="min-w-0 flex-1 text-left">
                                    <span @class(['block text-sm font-semibold', 'text-ink-subtle line-through' => ! $block->is_visible])>{{ __('admin.home.types.'.$block->type) }}</span>
                                    <span class="block truncate text-xs text-ink-subtle">
                                        {{ $block->anchor ? '#'.$block->anchor : '' }}
                                        @unless ($block->is_visible) · {{ __('admin.home.hidden') }} @endunless
                                    </span>
                                </button>
                                <button type="button" wire:click="toggleVisible({{ $block->id }})" class="text-[11px] font-bold tracking-[0.1em] text-ink-muted uppercase hover:text-ink">
                                    {{ $block->is_visible ? __('admin.home.hide') : __('admin.home.show') }}
                                </button>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="admin-card space-y-3" aria-labelledby="add-block-heading">
                <h2 id="add-block-heading" class="admin-heading">{{ __('admin.home.add') }}</h2>
                <div class="flex gap-2">
                    <label for="new-type" class="sr-only">{{ __('admin.home.block_type') }}</label>
                    <select id="new-type" wire:model="newType" class="form-input">
                        <option value="">{{ __('admin.home.choose_type') }}</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}">{{ __('admin.home.types.'.$type) }}</option>
                        @endforeach
                    </select>
                    <x-button type="button" size="sm" wire:click="addBlock">{{ __('admin.add') }}</x-button>
                </div>
                <x-admin.field-error for="newType" />
                <p class="form-help">{{ __('admin.home.add_help') }}</p>
            </section>
        </aside>

        {{-- Form blok terpilih --}}
        @if (! $selected)
            <p class="admin-card text-sm text-ink-muted">{{ __('admin.home.none_selected') }}</p>
        @else
            <form wire:submit="save" class="admin-card min-w-0 space-y-6" novalidate wire:key="editor-{{ $selected->id }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="admin-heading">{{ __('admin.home.edit_block') }}: {{ __('admin.home.types.'.$selected->type) }}</h2>
                    <x-button type="button" size="sm" variant="ghost" class="text-flame" wire:click="deleteBlock({{ $selected->id }})" wire:confirm="{{ __('admin.home.confirm_delete') }}">{{ __('admin.delete') }}</x-button>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="anchor" class="form-label">{{ __('admin.home.anchor') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                        <input id="anchor" type="text" wire:model="anchor" maxlength="40" class="form-input font-mono">
                        <p class="form-help">{{ __('admin.home.anchor_help') }}</p>
                        <x-admin.field-error for="anchor" />
                    </div>
                    @if (\App\Support\HomeBlockSchema::hasMediaSide($selected->type))
                        <fieldset>
                            <legend class="form-label">{{ __('admin.home.media_side') }}</legend>
                            <div class="flex gap-2">
                                @foreach (\App\Support\HomeBlockSchema::MEDIA_SIDES as $side)
                                    <label class="inline-flex cursor-pointer items-center gap-2 border border-line px-3 py-2 text-sm has-checked:border-ink">
                                        <input type="radio" wire:model="settings.media_side" value="{{ $side }}" class="accent-accent">
                                        {{ __('admin.home.media_sides.'.$side) }}
                                    </label>
                                @endforeach
                            </div>
                            <x-admin.field-error for="settings.media_side" />
                        </fieldset>
                    @endif
                </div>

                @foreach ($fields as $field)
                    @php
                        $key = $field['key'];
                        $label = __('admin.home.fields.'.$key);
                        $optional = ! ($field['required'] ?? false) && ! isset($field['min_items']);
                    @endphp
                    <div wire:key="field-{{ $selected->id }}-{{ $key }}" class="border-t border-line pt-5">
                        @switch($field['kind'])
                            @case('text')
                                <label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($optional)<span class="normal-case tracking-normal">({{ __('admin.optional') }})</span>@endif</label>
                                <input id="f-{{ $key }}" type="text" wire:model="content.{{ $key }}" maxlength="{{ $field['max'] ?? 255 }}" class="form-input">
                                <x-admin.field-error for="content.{{ $key }}" />
                                @break

                            @case('textarea')
                                <label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($optional)<span class="normal-case tracking-normal">({{ __('admin.optional') }})</span>@endif</label>
                                <textarea id="f-{{ $key }}" wire:model="content.{{ $key }}" rows="3" maxlength="{{ $field['max'] ?? 2000 }}" class="form-input"></textarea>
                                <x-admin.field-error for="content.{{ $key }}" />
                                @break

                            @case('lines')
                                <label for="f-{{ $key }}" class="form-label">{{ $label }}</label>
                                <textarea id="f-{{ $key }}" wire:model="linesText.{{ $key }}" rows="{{ min(8, max(2, ($field['max_items'] ?? 4))) }}" class="form-input"></textarea>
                                <p class="form-help">{{ __('admin.home.lines_help') }}</p>
                                <x-admin.field-error for="linesText.{{ $key }}" />
                                @break

                            @case('link')
                                <fieldset>
                                    <legend class="form-label">{{ $label }}</legend>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="f-{{ $key }}-label" class="sr-only">{{ $label }} ({{ __('admin.home.link_label') }})</label>
                                            <input id="f-{{ $key }}-label" type="text" wire:model="content.{{ $key }}.label" maxlength="60" placeholder="{{ __('admin.home.link_label') }}" class="form-input">
                                            <x-admin.field-error for="content.{{ $key }}.label" />
                                        </div>
                                        <div>
                                            <label for="f-{{ $key }}-href" class="sr-only">{{ $label }} ({{ __('admin.home.link_href') }})</label>
                                            <input id="f-{{ $key }}-href" type="text" wire:model="content.{{ $key }}.href" maxlength="500" placeholder="/koleksi/saveborneo" class="form-input font-mono">
                                            <x-admin.field-error for="content.{{ $key }}.href" />
                                        </div>
                                    </div>
                                    <p class="form-help">{{ __('admin.home.link_help') }}</p>
                                </fieldset>
                                @break

                            @case('photo')
                                <p class="form-label">{{ $label }}</p>
                                @include('livewire.admin.home.photo-field', ['path' => $key, 'photo' => $content[$key]])
                                @break

                            @case('photos')
                                <p class="form-label">{{ $label }}</p>
                                <x-admin.field-error for="content.{{ $key }}" />
                                <ul class="grid gap-4 lg:grid-cols-2">
                                    @foreach ($content[$key] as $i => $photo)
                                        <li wire:key="photo-{{ $key }}-{{ $i }}" class="space-y-3 border border-line p-3">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold tracking-[0.12em] uppercase">{{ __('admin.home.item', ['number' => $i + 1]) }}</span>
                                                <x-button type="button" size="sm" variant="ghost" class="ml-auto" wire:click="moveItem('{{ $key }}', {{ $i }}, -1)" :disabled="$loop->first" aria-label="{{ __('admin.images.move_up') }}">←</x-button>
                                                <x-button type="button" size="sm" variant="ghost" wire:click="moveItem('{{ $key }}', {{ $i }}, 1)" :disabled="$loop->last" aria-label="{{ __('admin.images.move_down') }}">→</x-button>
                                                <x-button type="button" size="sm" variant="ghost" class="text-flame" wire:click="removeItem('{{ $key }}', {{ $i }})">{{ __('admin.home.remove_item') }}</x-button>
                                            </div>
                                            @include('livewire.admin.home.photo-field', ['path' => $key.'.'.$i, 'photo' => $photo])
                                        </li>
                                    @endforeach
                                </ul>
                                @if (count($content[$key]) < ($field['max_items'] ?? 20))
                                    <x-button type="button" size="sm" variant="ghost" class="mt-3" wire:click="addItem('{{ $key }}')">+ {{ __('admin.home.add_photo') }}</x-button>
                                @endif
                                @break

                            @case('items')
                                <p class="form-label">{{ $label }}</p>
                                <x-admin.field-error for="content.{{ $key }}" />
                                <ul class="grid gap-4 lg:grid-cols-2">
                                    @foreach ($content[$key] as $i => $item)
                                        <li wire:key="item-{{ $key }}-{{ $i }}" class="space-y-3 border border-line p-3">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold tracking-[0.12em] uppercase">{{ __('admin.home.item', ['number' => $i + 1]) }}</span>
                                                <x-button type="button" size="sm" variant="ghost" class="ml-auto" wire:click="moveItem('{{ $key }}', {{ $i }}, -1)" :disabled="$loop->first" aria-label="{{ __('admin.home.move_up') }}">↑</x-button>
                                                <x-button type="button" size="sm" variant="ghost" wire:click="moveItem('{{ $key }}', {{ $i }}, 1)" :disabled="$loop->last" aria-label="{{ __('admin.home.move_down') }}">↓</x-button>
                                                <x-button type="button" size="sm" variant="ghost" class="text-flame" wire:click="removeItem('{{ $key }}', {{ $i }})">{{ __('admin.home.remove_item') }}</x-button>
                                            </div>
                                            @foreach ($field['fields'] as $sub)
                                                @php
                                                    $subId = 'f-'.$key.'-'.$i.'-'.$sub['key'];
                                                @endphp
                                                <div>
                                                    <label for="{{ $subId }}" class="form-label">{{ __('admin.home.fields.'.$sub['key']) }}</label>
                                                    @if ($sub['kind'] === 'select')
                                                        <select id="{{ $subId }}" wire:model="content.{{ $key }}.{{ $i }}.{{ $sub['key'] }}" class="form-input">
                                                            @foreach ($sub['options'] as $option)
                                                                <option value="{{ $option }}">{{ __('admin.home.icons.'.$option) }}</option>
                                                            @endforeach
                                                        </select>
                                                    @elseif ($sub['kind'] === 'textarea')
                                                        <textarea id="{{ $subId }}" wire:model="content.{{ $key }}.{{ $i }}.{{ $sub['key'] }}" rows="3" maxlength="{{ $sub['max'] ?? 2000 }}" class="form-input"></textarea>
                                                    @else
                                                        <input id="{{ $subId }}" type="text" wire:model="content.{{ $key }}.{{ $i }}.{{ $sub['key'] }}" maxlength="{{ $sub['max'] ?? 255 }}" class="form-input">
                                                    @endif
                                                    <x-admin.field-error for="content.{{ $key }}.{{ $i }}.{{ $sub['key'] }}" />
                                                </div>
                                            @endforeach
                                        </li>
                                    @endforeach
                                </ul>
                                @if (count($content[$key]) < ($field['max_items'] ?? 20))
                                    <x-button type="button" size="sm" variant="ghost" class="mt-3" wire:click="addItem('{{ $key }}')">+ {{ __('admin.home.add_item') }}</x-button>
                                @endif
                                @break
                        @endswitch
                    </div>
                @endforeach

                <div class="flex items-center gap-4 border-t border-line pt-5">
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">{{ __('admin.save') }}</span>
                        <span wire:loading wire:target="save">{{ __('admin.saving') }}</span>
                    </x-button>
                    @if ($errors->isNotEmpty())
                        <p class="form-error" role="alert">{{ __('admin.products.has_errors') }}</p>
                    @endif
                </div>
            </form>
        @endif
    </div>
</div>
