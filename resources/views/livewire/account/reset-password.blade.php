<x-auth-card :title="__('store.auth.reset_title')">
    <form wire:submit="resetPassword" class="space-y-5" novalidate>
        <div>
            <label for="reset-email" class="store-label">{{ __('store.auth.email') }}</label>
            <input id="reset-email" type="email" wire:model="email" autocomplete="username" required class="store-input" @error('email') aria-invalid="true" aria-describedby="reset-email-error" @enderror>
            @error('email')
                <p id="reset-email-error" class="store-error">{{ $message }}</p>
                @if ($message === __('store.auth.reset_invalid'))
                    <p class="mt-1.5 text-sm"><a href="{{ route('password.request') }}" class="store-link">{{ __('store.auth.forgot_submit') }}</a></p>
                @endif
            @enderror
        </div>

        <div>
            <label for="reset-password" class="store-label">{{ __('store.account.new_password') }}</label>
            <input id="reset-password" type="password" wire:model="password" autocomplete="new-password" required class="store-input" aria-describedby="reset-password-help @error('password') reset-password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <p id="reset-password-help" class="mt-1.5 text-sm text-ink-subtle">{{ __('store.auth.password_help') }}</p>
            @error('password') <p id="reset-password-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="reset-password-confirmation" class="store-label">{{ __('store.auth.password_confirmation') }}</label>
            <input id="reset-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="store-input">
        </div>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">{{ __('store.auth.reset_submit') }}</x-button>
    </form>
</x-auth-card>
