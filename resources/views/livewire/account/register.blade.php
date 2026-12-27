<x-auth-card :title="__('store.auth.register_title')" :intro="__('store.auth.register_intro')">
    <form wire:submit="register" class="space-y-5" novalidate>
        <div>
            <label for="register-name" class="store-label">{{ __('store.auth.name') }}</label>
            <input id="register-name" type="text" wire:model="name" autocomplete="name" required maxlength="120" class="store-input" @error('name') aria-invalid="true" aria-describedby="register-name-error" @enderror>
            @error('name') <p id="register-name-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="register-email" class="store-label">{{ __('store.auth.email') }}</label>
            <input id="register-email" type="email" wire:model="email" autocomplete="email" required class="store-input" @error('email') aria-invalid="true" aria-describedby="register-email-error" @enderror>
            @error('email') <p id="register-email-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="register-password" class="store-label">{{ __('store.auth.password') }}</label>
            <input id="register-password" type="password" wire:model="password" autocomplete="new-password" required class="store-input" aria-describedby="register-password-help @error('password') register-password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <p id="register-password-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.auth.password_help') }}</p>
            @error('password') <p id="register-password-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="register-password-confirmation" class="store-label">{{ __('store.auth.password_confirmation') }}</label>
            <input id="register-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="store-input">
        </div>

        {{-- Persetujuan promo terpisah dari pendaftaran dan tidak dicentang dari awal (UU PDP). --}}
        <div class="border border-line bg-surface-raised p-4">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" wire:model="marketingConsent" class="mt-1 size-4 shrink-0 accent-accent" aria-describedby="register-consent-help">
                <span>{{ __('store.auth.marketing_consent') }}</span>
            </label>
            <p id="register-consent-help" class="mt-2 pl-7 text-sm text-ink-subtle">{{ __('store.auth.marketing_consent_help') }}</p>
        </div>

        <p class="text-sm text-ink-subtle">{{ __('store.auth.privacy_note') }}</p>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="register">{{ __('store.auth.register_submit') }}</x-button>

        <p class="text-center text-sm text-ink-muted">
            {{ __('store.auth.have_account') }} <a href="{{ route('login') }}" wire:navigate class="store-link text-ink">{{ __('store.auth.login_link') }}</a>
        </p>
    </form>
</x-auth-card>
