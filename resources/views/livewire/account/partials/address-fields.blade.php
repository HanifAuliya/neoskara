{{--
    Isian alamat (AddressForm di properti `form`). Dipakai di /akun/alamat dan di checkout.
    Ongkir dihitung dari kode pos; provinsi dipilih dari daftar, kota dan kecamatan diketik.
--}}
@foreach ([['label', 'text', 'off', 40, __('store.address.label_help')], ['recipient_name', 'text', 'name', 120, null]] as [$field, $type, $autocomplete, $maxlength, $help])
    @include('livewire.account.partials.address-input')
@endforeach

<div class="sm:col-span-2">
    <label for="address-street" class="store-label">{{ __('store.address.street') }}</label>
    <textarea id="address-street" wire:model="form.street" rows="2" maxlength="500" autocomplete="street-address" required class="store-input py-3" aria-describedby="address-street-help @error('form.street') address-street-error @enderror" @error('form.street') aria-invalid="true" @enderror></textarea>
    <p id="address-street-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.address.street_help') }}</p>
    @error('form.street') <p id="address-street-error" class="store-error">{{ $message }}</p> @enderror
</div>

@foreach ([['district', 'text', 'address-level3', 80, null], ['city', 'text', 'address-level2', 80, null]] as [$field, $type, $autocomplete, $maxlength, $help])
    @include('livewire.account.partials.address-input')
@endforeach

<div>
    <label for="address-province" class="store-label">{{ __('store.address.province') }}</label>
    <div class="relative">
        <select
            id="address-province"
            wire:model="form.province"
            autocomplete="address-level1"
            required
            class="store-input appearance-none pr-11"
            @error('form.province') aria-invalid="true" aria-describedby="address-province-error" @enderror
        >
            <option value="">{{ __('store.address.province_placeholder') }}</option>
            @foreach (\App\Support\Provinces::ALL as $province)
                <option value="{{ $province }}">{{ $province }}</option>
            @endforeach
        </select>
        <svg class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-ink-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </div>
    @error('form.province') <p id="address-province-error" class="store-error">{{ $message }}</p> @enderror
</div>

@foreach ([['postal_code', 'text', 'postal-code', 5, __('store.address.postal_help')], ['phone', 'tel', 'tel', 20, __('store.address.phone_help')]] as [$field, $type, $autocomplete, $maxlength, $help])
    @include('livewire.account.partials.address-input')
@endforeach

<label class="flex cursor-pointer items-center gap-3 sm:col-span-2">
    <input type="checkbox" wire:model="form.is_default" class="size-4 shrink-0 accent-accent">
    <span>{{ __('store.address.is_default') }}</span>
</label>
