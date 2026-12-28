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

<x-container class="py-14 md:py-24">
    <div class="mx-auto w-full max-w-3xl">
        <a href="{{ route('account') }}" wire:navigate class="text-xs font-semibold tracking-[0.14em] text-ink-muted uppercase hover:text-ink">&larr; {{ __('store.address.back') }}</a>
        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <x-kicker>{{ __('store.account.title') }}</x-kicker>
                <h1 class="mt-2.5 text-[clamp(2.5rem,7vw,4rem)]">{{ __('store.address.title') }}</h1>
            </div>
            @unless ($showForm)
                <x-button size="sm" wire:click="create" :disabled="$addresses->count() >= $max">{{ __('store.address.add') }}</x-button>
            @endunless
        </div>
        <p class="mt-4 text-ink-muted">{{ __('store.address.intro') }}</p>

        <div aria-live="polite">
            @if ($notice)
                <div role="status" wire:key="address-notice-{{ md5($notice) }}" class="mt-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</div>
            @endif
        </div>

        @if ($showForm)
            <section class="mt-8 border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="address-form-title" wire:key="address-form-{{ $editingId ?? 'new' }}">
                <h2 id="address-form-title" class="text-2xl">{{ $editingId ? __('store.address.edit_title') : __('store.address.new_title') }}</h2>
                <form wire:submit="save" class="mt-5 grid gap-5 sm:grid-cols-2" novalidate>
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
                    <div class="flex flex-wrap gap-3 sm:col-span-2">
                        <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="save">{{ __('store.address.save') }}</x-button>
                        <x-button size="sm" variant="ghost" wire:click="cancel">{{ __('store.address.cancel') }}</x-button>
                    </div>
                </form>
            </section>
        @endif

        <section class="mt-8" aria-label="{{ __('store.address.title') }}">
            @if ($addresses->isEmpty())
                <p class="border border-line bg-surface-raised px-5 py-10 text-center text-ink-muted">{{ __('store.address.empty') }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ($addresses as $address)
                        <li wire:key="address-{{ $address->id }}" @class(['flex flex-col border bg-surface-raised p-5', 'border-ink' => $address->is_default, 'border-line' => ! $address->is_default])>
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="font-sans text-base font-bold tracking-normal normal-case">{{ $address->label }}</h2>
                                @if ($address->is_default)
                                    <x-badge>{{ __('store.address.default_badge') }}</x-badge>
                                @endif
                            </div>
                            <p class="mt-3 text-sm font-semibold">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ $address->summary() }}</p>
                            <div class="mt-auto flex flex-wrap gap-x-4 gap-y-2 pt-4 text-xs font-semibold tracking-[0.12em] uppercase">
                                <button type="button" wire:click="edit({{ $address->id }})" class="underline underline-offset-4 hover:text-accent">{{ __('store.address.edit') }}</button>
                                @unless ($address->is_default)
                                    <button type="button" wire:click="makeDefault({{ $address->id }})" class="underline underline-offset-4 hover:text-accent">{{ __('store.address.set_default') }}</button>
                                @endunless
                                <button type="button" wire:click="delete({{ $address->id }})" wire:confirm="{{ __('store.address.delete_confirm') }}" class="text-ink-muted underline underline-offset-4 hover:text-ink">{{ __('store.address.delete') }}</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-container>
