{{-- Bagian bebas: kolom berisi elemen. Drag elemen untuk mengurutkan atau memindah ke kolom lain. --}}
@php
    use App\Support\BlockSchema;

    $columns = $form->columns();
@endphp

@if ($element !== null)
    @include('livewire.admin.pages.element-panel')
@else
    <div class="space-y-4">
        <p class="form-help">{{ __('admin.blocks.section_help') }}</p>

        @foreach ($columns as $ci => $column)
            <div class="space-y-2 border border-line p-3" wire:key="col-{{ $column['id'] }}">
                <div class="flex items-center gap-2 text-[11px] font-bold tracking-[0.12em] uppercase">
                    <span>{{ __('admin.blocks.column', ['number' => $ci + 1]) }}</span>
                    <button type="button" wire:click="moveItem('columns', {{ $ci }}, -1)" @disabled($loop->first) class="ml-auto text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_left') }}">←</button>
                    <button type="button" wire:click="moveItem('columns', {{ $ci }}, 1)" @disabled($loop->last) class="text-ink-muted hover:text-ink disabled:opacity-30" aria-label="{{ __('admin.blocks.move_right') }}">→</button>
                    @if (count($columns) > 1)
                        <button type="button" wire:click="removeItem('columns', {{ $ci }})" wire:confirm="{{ __('admin.blocks.remove_column_confirm') }}" class="text-flame hover:underline">{{ __('admin.blocks.remove') }}</button>
                    @endif
                </div>

                <ul wire:sort="sortElement" wire:sort:group="elements-{{ $selectedId }}" wire:sort:group-id="{{ $column['id'] }}" class="min-h-10 space-y-1.5">
                    @foreach ($column['elements'] as $el)
                        <li wire:key="el-{{ $el['id'] }}" wire:sort:item="{{ $el['id'] }}" class="flex items-center gap-1 border border-line bg-surface-deep">
                            <span wire:sort:handle class="grid h-10 w-7 shrink-0 cursor-grab place-items-center text-ink-subtle hover:text-ink" title="{{ __('admin.blocks.drag') }}" aria-hidden="true">⠿</span>
                            <button type="button" wire:click="selectElement('{{ $el['id'] }}')" class="min-w-0 flex-1 py-1.5 text-left">
                                <span class="block text-[11px] font-bold tracking-[0.12em] uppercase">{{ __('admin.blocks.elements.'.$el['type']) }}</span>
                                <span class="block truncate text-xs text-ink-muted">{{ BlockSchema::summary($el) ?: '—' }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div x-data="{ type: '' }" class="flex gap-2">
                    <label for="add-el-{{ $column['id'] }}" class="sr-only">{{ __('admin.blocks.add_element') }}</label>
                    <select id="add-el-{{ $column['id'] }}" x-model="type" class="form-input py-1.5 text-xs">
                        <option value="">+ {{ __('admin.blocks.add_element') }}</option>
                        @foreach (BlockSchema::ELEMENT_TYPES as $elType)
                            <option value="{{ $elType }}">{{ __('admin.blocks.elements.'.$elType) }}</option>
                        @endforeach
                    </select>
                    <button type="button" x-bind:disabled="! type" x-on:click="$wire.addElement({{ $ci }}, type); type = ''" class="shrink-0 bg-ink px-3 text-[11px] font-bold tracking-[0.12em] text-surface uppercase disabled:opacity-40">{{ __('admin.blocks.add_button') }}</button>
                </div>
            </div>
        @endforeach

        @if (count($columns) < BlockSchema::MAX_COLUMNS)
            <button type="button" wire:click="addItem('columns')" class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">+ {{ __('admin.blocks.add_column') }}</button>
        @endif
        <x-admin.field-error for="form.content.columns" />
    </div>
@endif
