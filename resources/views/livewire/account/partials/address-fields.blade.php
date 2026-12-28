{{--
    Isian alamat (AddressForm di properti `form`, PicksShippingArea untuk wilayah). Dipakai di
    /akun/alamat dan di checkout. Provinsi/kota/kecamatan/kode pos tidak diketik: dipilih dari
    daftar wilayah API ongkir, lalu diisi server.
--}}
@php
    $fields = [
        ['label', 'text', 'off', 40, 'sm:col-span-1'],
        ['recipient_name', 'text', 'name', 120, 'sm:col-span-1'],
        ['phone', 'tel', 'tel', 20, 'sm:col-span-1'],
    ];
    $help = ['label' => __('store.address.label_help'), 'phone' => __('store.address.phone_help')];
    $areaErrors = collect(['form.area_id', 'form.area_query', 'form.province', 'form.city', 'form.district', 'form.postal_code'])
        ->flatMap(fn (string $key): array => $errors->get($key))
        ->unique();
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
            required
            class="store-input"
            @error('form.'.$field) aria-invalid="true" @enderror
            aria-describedby="@isset($help[$field]) address-{{ $field }}-help @endisset @error('form.'.$field) address-{{ $field }}-error @enderror"
        >
        @isset($help[$field]) <p id="address-{{ $field }}-help" class="mt-1.5 text-sm text-ink-subtle">{{ $help[$field] }}</p> @endisset
        @error('form.'.$field) <p id="address-{{ $field }}-error" class="store-error">{{ $message }}</p> @enderror
    </div>
@endforeach

<div class="sm:col-span-2" data-area-picker>
    @if ($form->area_id !== '')
        <p class="store-label">{{ __('store.address.area') }}</p>
        <div class="flex flex-wrap items-center justify-between gap-3 border border-line px-4 py-3">
            <span class="text-sm font-semibold" data-area-chosen>{{ $form->area_label }}</span>
            <button type="button" wire:click="clearArea" class="text-xs font-semibold tracking-[0.12em] uppercase underline underline-offset-4 hover:text-accent">{{ __('store.address.area_change') }}</button>
        </div>
    @else
        <label for="address-area" class="store-label">{{ __('store.address.area') }}</label>
        <input
            id="address-area"
            type="search"
            wire:model.live.debounce.500ms="form.area_query"
            autocomplete="off"
            maxlength="80"
            placeholder="{{ __('store.address.area_placeholder') }}"
            class="store-input"
            role="combobox"
            aria-expanded="{{ $areaResults === [] ? 'false' : 'true' }}"
            aria-controls="address-area-results"
            aria-describedby="address-area-help @if ($areaErrors->isNotEmpty()) address-area-error @endif"
            @if ($areaErrors->isNotEmpty()) aria-invalid="true" @endif
        >
        <p id="address-area-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.address.area_help') }}</p>
        <p wire:loading wire:target="form.area_query" class="mt-1.5 text-sm text-ink-muted">{{ __('store.address.area_searching') }}</p>
        @if ($areaResults !== [])
            <ul id="address-area-results" role="listbox" class="mt-2 max-h-64 divide-y divide-line overflow-y-auto border border-line">
                @foreach ($areaResults as $result)
                    <li wire:key="area-{{ md5($result['id']) }}" role="option" aria-selected="false">
                        <button type="button" wire:click="chooseArea(@js($result['id']))" class="block w-full px-4 py-3 text-left text-sm hover:bg-ink/10">{{ $result['label'] }}</button>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($areaMessage)
            <p class="mt-1.5 text-sm text-flame" role="status">{{ $areaMessage }}</p>
        @endif
    @endif
    @if ($areaErrors->isNotEmpty())
        <p id="address-area-error" class="store-error">{{ $areaErrors->first() }}</p>
    @endif
</div>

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
