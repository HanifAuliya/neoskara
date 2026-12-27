{{-- Blok terpilih: isi (atau kolom & elemen untuk Bagian bebas), lalu tata letak & warna. --}}
@php
    use App\Support\BlockLayout;
    use App\Support\BlockSchema;

    $type = $form->type;
@endphp

<div x-data="{ tab: 'content' }" wire:key="panel-{{ $selectedId }}">
    <div class="sticky top-0 z-10 space-y-3 border-b border-line bg-surface-raised p-5">
        <button type="button" wire:click="deselect" class="text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-ink">← {{ __('admin.blocks.back') }}</button>
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="admin-heading">{{ __('admin.blocks.types.'.$type) }}</h2>
                <p class="form-help">{{ __('admin.blocks.type_help.'.$type) }}</p>
            </div>
            <label class="flex shrink-0 items-center gap-2 text-xs">
                <input type="checkbox" wire:model.live="form.visible" class="size-4 accent-accent">
                {{ __('admin.blocks.visible') }}
            </label>
        </div>
        <div class="flex flex-wrap gap-2 text-[11px] font-bold tracking-[0.1em] uppercase">
            <button type="button" wire:click="duplicateBlock('{{ $selectedId }}')" class="text-ink-muted hover:text-ink">{{ __('admin.blocks.duplicate') }}</button>
            <button type="button" wire:click="deleteBlock('{{ $selectedId }}')" wire:confirm="{{ __('admin.blocks.delete_confirm') }}" class="text-flame hover:underline">{{ __('admin.blocks.delete') }}</button>
            <span wire:loading.delay class="ml-auto text-ink-subtle normal-case">{{ __('admin.blocks.saving') }}</span>
        </div>
        <div class="flex border border-line" role="tablist">
            <button type="button" role="tab" x-on:click="tab = 'content'" x-bind:aria-selected="(tab === 'content').toString()" class="flex-1 px-3 py-2 text-[11px] font-bold tracking-[0.12em] text-ink-muted uppercase aria-selected:bg-ink aria-selected:text-surface">{{ __('admin.blocks.tab_content') }}</button>
            <button type="button" role="tab" x-on:click="tab = 'layout'" x-bind:aria-selected="(tab === 'layout').toString()" class="flex-1 px-3 py-2 text-[11px] font-bold tracking-[0.12em] text-ink-muted uppercase aria-selected:bg-ink aria-selected:text-surface">{{ __('admin.blocks.tab_layout') }}</button>
        </div>
    </div>

    @if ($errors->any())
        <p role="alert" class="mx-5 mt-4 border border-accent/60 bg-accent/10 px-3 py-2 text-xs">{{ __('admin.blocks.not_saved') }}</p>
    @endif

    <div x-show="tab === 'content'" class="space-y-5 p-5">
        @if ($type === 'section')
            @include('livewire.admin.pages.section-panel')
        @else
            @foreach (BlockSchema::fields($type) as $field)
                @include('livewire.admin.pages.field', [
                    'field' => $field,
                    'path' => $field['key'],
                    'label' => __('admin.blocks.fields.'.$field['key']),
                    'linesModel' => 'form.linesText.'.$field['key'],
                ])
            @endforeach
        @endif
    </div>

    <div x-show="tab === 'layout'" x-cloak class="space-y-5 p-5">
        @include('livewire.admin.pages.layout-fields', [
            'keys' => BlockLayout::supports($type),
            'base' => 'form.settings',
            'values' => $form->settings,
            'options' => BlockLayout::OPTIONS,
        ])

        <div>
            <label for="block-anchor" class="form-label">{{ __('admin.blocks.anchor') }}</label>
            <input id="block-anchor" type="text" wire:model.live.debounce.700ms="form.anchor" maxlength="40" class="form-input" placeholder="mis. promo">
            <p class="form-help">{{ __('admin.blocks.anchor_help') }}</p>
            <x-admin.field-error for="form.anchor" />
        </div>
    </div>
</div>
