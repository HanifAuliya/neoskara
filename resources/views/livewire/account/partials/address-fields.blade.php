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
        <div class="flex min-h-12 flex-wrap items-center justify-between gap-3 rounded-(--radius-field) border border-ink px-4 py-2.5">
            <span class="flex items-center gap-2.5 text-sm font-semibold" data-area-chosen>
                <svg class="size-4 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                {{ $form->area_label }}
            </span>
            <button type="button" wire:click="clearArea" class="text-xs font-semibold tracking-[0.12em] uppercase underline underline-offset-4 hover:text-accent">{{ __('store.address.area_change') }}</button>
        </div>
    @else
        {{-- Combobox: ketik untuk mencari, panah atas/bawah untuk memilih, Enter untuk memakai, Esc untuk menutup. --}}
        <div
            class="relative"
            x-data="{ open: false, active: -1, get count() { return $wire.areaResults.length } }"
            x-effect="const total = $wire.areaResults.length; active = total ? 0 : -1; open = total > 0"
            x-on:click.outside="open = false"
            x-on:keydown.escape="open = false"
        >
            <label for="address-area" class="store-label">{{ __('store.address.area') }}</label>
            <div class="relative">
                <svg class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input
                    id="address-area"
                    type="text"
                    wire:model.live.debounce.400ms="form.area_query"
                    autocomplete="off"
                    maxlength="80"
                    placeholder="{{ __('store.address.area_placeholder') }}"
                    class="store-input pr-11 pl-11"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="address-area-results"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    x-bind:aria-activedescendant="open && active >= 0 ? 'address-area-option-' + active : null"
                    x-on:focus="open = count > 0"
                    x-on:keydown.arrow-down.prevent="if (count) { open = true; active = (active + 1) % count }"
                    x-on:keydown.arrow-up.prevent="if (count) { open = true; active = (active - 1 + count) % count }"
                    x-on:keydown.enter.prevent="if (open && active >= 0) { $refs['areaOption' + active]?.click() }"
                    aria-describedby="address-area-help @if ($areaErrors->isNotEmpty()) address-area-error @endif"
                    @if ($areaErrors->isNotEmpty()) aria-invalid="true" @endif
                >
                <span class="pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true">
                    <svg wire:loading.remove wire:target="form.area_query" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
                    <svg wire:loading wire:target="form.area_query" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.2-8.6" stroke-linecap="round" /></svg>
                </span>
            </div>

            <ul
                id="address-area-results"
                role="listbox"
                aria-label="{{ __('store.address.area') }}"
                x-show="open"
                x-cloak
                class="absolute inset-x-0 top-full z-30 mt-1 max-h-72 overflow-y-auto rounded-(--radius-field) border border-ink bg-surface-raised shadow-2xl"
            >
                @foreach ($areaResults as $index => $result)
                    <li wire:key="area-{{ md5($result['id']) }}" id="address-area-option-{{ $index }}" role="option" x-bind:aria-selected="active === {{ $index }} ? 'true' : 'false'">
                        <button
                            type="button"
                            x-ref="areaOption{{ $index }}"
                            wire:click="chooseArea(@js($result['id']))"
                            x-on:mouseenter="active = {{ $index }}"
                            x-bind:class="active === {{ $index }} ? 'bg-ink/10' : ''"
                            tabindex="-1"
                            class="flex w-full items-center gap-3 border-b border-line px-4 py-3 text-left text-sm last:border-0"
                        >
                            <svg class="size-4 shrink-0 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                            <span>{{ $result['label'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>

            <p id="address-area-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.address.area_help') }}</p>
            @if ($areaMessage)
                <p class="mt-1.5 text-sm text-flame" role="status">{{ $areaMessage }}</p>
            @endif
        </div>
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
