{{-- Satu isian teks alamat. Variabel: $field, $type, $autocomplete, $maxlength, $help (boleh null). --}}
<div>
    <label for="address-{{ $field }}" class="store-label">{{ __('store.address.'.$field) }}</label>
    <input
        id="address-{{ $field }}"
        type="{{ $type }}"
        wire:model="form.{{ $field }}"
        autocomplete="{{ $autocomplete }}"
        maxlength="{{ $maxlength }}"
        @if ($field === 'postal_code') inputmode="numeric" pattern="[0-9]*" @endif
        @if ($field === 'district') placeholder="{{ __('store.address.optional') }}" @else required @endif
        class="store-input"
        @error('form.'.$field) aria-invalid="true" @enderror
        aria-describedby="@if ($help) address-{{ $field }}-help @endif @error('form.'.$field) address-{{ $field }}-error @enderror"
    >
    @if ($help) <p id="address-{{ $field }}-help" class="mt-1.5 text-sm text-ink-subtle">{{ $help }}</p> @endif
    @error('form.'.$field) <p id="address-{{ $field }}-error" class="store-error">{{ $message }}</p> @enderror
</div>
