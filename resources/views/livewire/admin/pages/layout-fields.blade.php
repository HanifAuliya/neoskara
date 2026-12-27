{{-- Pilihan preset tata letak & warna. $keys = kunci yang didukung, $base = prefix model, $values = nilai saat ini. --}}
@foreach ($keys as $key)
    @continue(in_array($key, ['background_custom', 'text_custom'], true))
    @php
        $id = str_replace('.', '-', $base).'-'.$key;
        $customKey = match ($key) {
            'background' => 'background_custom',
            'text_color' => 'text_custom',
            default => null,
        };
    @endphp
    <fieldset>
        <legend class="form-label">{{ __('admin.blocks.layout.'.$key) }}</legend>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($options[$key] as $option)
                <label @class(['cursor-pointer border px-2.5 py-1.5 text-xs transition-colors has-checked:border-ink has-checked:bg-ink has-checked:text-surface', 'border-line text-ink-muted hover:text-ink'])>
                    <input type="radio" class="sr-only" name="{{ $id }}" value="{{ $option }}" wire:model.live="{{ $base }}.{{ $key }}">
                    @if (in_array($key, ['background', 'text_color'], true) && ! in_array($option, ['auto', 'custom', 'transparent'], true))
                        <span class="mr-1 inline-block size-3 border border-line align-[-1px]" style="background: var(--color-{{ ['raised' => 'surface-raised', 'deep' => 'surface-deep', 'muted' => 'ink-muted'][$option] ?? $option }})"></span>
                    @endif
                    {{ __('admin.blocks.options.'.$key.'.'.$option) }}
                </label>
            @endforeach
        </div>
        @if ($customKey !== null && ($values[$key] ?? '') === 'custom')
            <div class="mt-2 flex items-center gap-2" x-data="{ value: $wire.entangle(@js($base.'.'.$customKey)).live }">
                <input type="color" x-model.lazy="value" class="h-9 w-12 cursor-pointer border border-line bg-transparent" aria-label="{{ __('admin.blocks.layout.'.$key) }}">
                <input type="text" x-model.lazy="value" maxlength="7" class="form-input w-28 font-mono" placeholder="#rrggbb" aria-label="{{ __('admin.blocks.hex') }}">
            </div>
            <x-admin.field-error for="{{ $base }}.{{ $customKey }}" />
        @endif
        <x-admin.field-error for="{{ $base }}.{{ $key }}" />
    </fieldset>
@endforeach
