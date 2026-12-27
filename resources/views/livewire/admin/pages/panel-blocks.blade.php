@php
    use App\Support\BlockSchema;
@endphp

{{-- Daftar blok: drag untuk mengurutkan, klik untuk mengedit. --}}
<div class="space-y-5 p-5">
    <div>
        <h2 class="admin-heading">{{ __('admin.blocks.list_title') }}</h2>
        <p class="form-help">{{ __('admin.blocks.list_help') }}</p>
    </div>

    @if ($blocks === [])
        <p class="text-sm text-ink-muted">{{ __('admin.blocks.empty') }}</p>
    @else
        <ul wire:sort="sortBlock" class="space-y-1.5">
            @foreach ($blocks as $block)
                <li wire:key="block-{{ $block['id'] }}" wire:sort:item="{{ $block['id'] }}" @class(['flex items-center gap-1 border border-line bg-surface-deep', 'opacity-50' => ! $block['visible']])>
                    <span wire:sort:handle class="grid h-12 w-8 shrink-0 cursor-grab place-items-center text-ink-subtle hover:text-ink" title="{{ __('admin.blocks.drag') }}" aria-hidden="true">⠿</span>
                    <button type="button" wire:click="select('{{ $block['id'] }}')" class="min-w-0 flex-1 py-2 text-left">
                        <span class="block text-xs font-bold tracking-[0.12em] uppercase">{{ __('admin.blocks.types.'.$block['type']) }}</span>
                        <span class="block truncate text-xs text-ink-muted">{{ BlockSchema::summary($block) ?: '—' }}</span>
                    </button>
                    <button type="button" wire:click="toggleVisible('{{ $block['id'] }}')" class="px-2 py-2 text-[11px] font-bold tracking-[0.1em] text-ink-muted uppercase hover:text-ink" aria-label="{{ $block['visible'] ? __('admin.blocks.hide') : __('admin.blocks.show') }}: {{ __('admin.blocks.types.'.$block['type']) }}">
                        {{ $block['visible'] ? __('admin.blocks.visible') : __('admin.blocks.hidden') }}
                    </button>
                </li>
            @endforeach
        </ul>
    @endif

    <form wire:submit="addBlock" class="space-y-2 border-t border-line pt-5">
        <label for="new-block" class="form-label">{{ __('admin.blocks.add') }}</label>
        <div class="flex gap-2">
            <select id="new-block" wire:model="newType" class="form-input">
                <option value="">{{ __('admin.blocks.choose_type') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}">{{ __('admin.blocks.types.'.$type) }}</option>
                @endforeach
            </select>
            <x-button type="submit" size="sm">{{ __('admin.blocks.add_button') }}</x-button>
        </div>
        <x-admin.field-error for="newType" />
        <p class="form-help">{{ __('admin.blocks.add_help') }}</p>
    </form>
</div>
