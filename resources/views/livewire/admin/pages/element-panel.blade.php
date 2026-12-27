{{-- Elemen terpilih di Bagian bebas: isi lalu gaya (perataan, warna). --}}
@php
    use App\Support\BlockLayout;
    use App\Support\BlockSchema;

    $data = $element['data'];
    $path = $element['path'];
@endphp

<div class="space-y-5" wire:key="element-{{ $data['id'] }}">
    <div class="flex flex-wrap items-center gap-3">
        <button type="button" wire:click="selectElement(null)" class="text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-ink">← {{ __('admin.blocks.back_columns') }}</button>
        <span class="ml-auto text-[11px] font-bold tracking-[0.12em] uppercase">{{ __('admin.blocks.elements.'.$data['type']) }}</span>
    </div>
    <div class="flex gap-3 text-[11px] font-bold tracking-[0.1em] uppercase">
        <button type="button" wire:click="duplicateElement('{{ $data['id'] }}')" class="text-ink-muted hover:text-ink">{{ __('admin.blocks.duplicate') }}</button>
        <button type="button" wire:click="removeElement('{{ $data['id'] }}')" wire:confirm="{{ __('admin.blocks.delete_element_confirm') }}" class="text-flame hover:underline">{{ __('admin.blocks.delete') }}</button>
    </div>

    @foreach (BlockSchema::elementFields($data['type']) as $field)
        @include('livewire.admin.pages.field', [
            'field' => $field,
            'path' => $path.'.'.$field['key'],
            'label' => __('admin.blocks.element_fields.'.$field['key']),
            'linesModel' => '',
        ])
    @endforeach

    @if ($data['type'] === 'products')
        <p class="form-help">{{ __('admin.blocks.products_help') }}</p>
    @endif

    <div class="space-y-5 border-t border-line pt-5">
        <h3 class="form-label">{{ __('admin.blocks.element_style') }}</h3>
        @include('livewire.admin.pages.layout-fields', [
            'keys' => array_keys(BlockLayout::ELEMENT_OPTIONS),
            'base' => 'form.content.'.$path.'.style',
            'values' => $data['style'],
            'options' => BlockLayout::ELEMENT_OPTIONS,
        ])
    </div>
</div>
