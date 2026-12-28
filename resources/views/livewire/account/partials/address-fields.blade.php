{{-- Isian alamat (AddressForm di properti `form`). Dipakai di /akun/alamat dan di checkout. --}}
@php
    $fields = [
        ['label', 'text', 'off', 40, 'sm:col-span-1'],
        ['recipient_name', 'text', 'name', 120, 'sm:col-span-1'],
        ['phone', 'tel', 'tel', 20, 'sm:col-span-1'],
        ['province', 'text', 'address-level1', 80, 'sm:col-span-1'],
        ['city', 'text', 'address-level2', 80, 'sm:col-span-1'],
        ['district', 'text', 'address-level3', 80, 'sm:col-span-1'],
        ['postal_code', 'text', 'postal-code', 5, 'sm:col-span-1'],
    ];
    $help = ['label' => __('store.address.label_help'), 'phone' => __('store.address.phone_help')];
@endphp
@foreach ($fields as [$field, $type, $autocomplete, $maxlength, $span])
    <div class="{{ $span }}">
        <label for="address-{{ $field }}" class="store-label">{{ __('store.address.'.$field) }}</label>
        <input
            id="address-{{ $field }}"
            type="{{ $type }}"
            wire:model="form.{{ $field }}"
            autocomplete="{{ $autocomplete }}"
            maxlength="{{ $maxlength }}"
            @if ($field === 'postal_code') inputmode="numeric" pattern="[0-9]*" @endif
            required
            class="store-input"
            @error('form.'.$field) aria-invalid="true" @enderror
            aria-describedby="@isset($help[$field]) address-{{ $field }}-help @endisset @error('form.'.$field) address-{{ $field }}-error @enderror"
        >
        @isset($help[$field]) <p id="address-{{ $field }}-help" class="mt-1.5 text-sm text-ink-subtle">{{ $help[$field] }}</p> @endisset
        @error('form.'.$field) <p id="address-{{ $field }}-error" class="store-error">{{ $message }}</p> @enderror
    </div>
@endforeach
<div class="sm:col-span-2">
    <label for="address-street" class="store-label">{{ __('store.address.street') }}</label>
    <textarea id="address-street" wire:model="form.street" rows="3" maxlength="500" autocomplete="street-address" required class="store-input" aria-describedby="address-street-help @error('form.street') address-street-error @enderror" @error('form.street') aria-invalid="true" @enderror></textarea>
    <p id="address-street-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.address.street_help') }}</p>
    @error('form.street') <p id="address-street-error" class="store-error">{{ $message }}</p> @enderror
</div>
<label class="flex cursor-pointer items-center gap-3 sm:col-span-2">
    <input type="checkbox" wire:model="form.is_default" class="size-4 shrink-0 accent-accent">
    <span>{{ __('store.address.is_default') }}</span>
</label>
