<x-auth-card :title="__('store.auth.login_title')" :intro="__('store.auth.login_intro')">
    <form wire:submit="login" class="space-y-5" novalidate>
        <div>
            <label for="login-email" class="store-label">{{ __('store.auth.email') }}</label>
            <input id="login-email" type="email" wire:model="email" autocomplete="username" required autofocus class="store-input" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
            @error('email') <p id="login-email-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-baseline justify-between gap-3">
                <label for="login-password" class="store-label">{{ __('store.auth.password') }}</label>
                <a href="{{ route('password.request') }}" wire:navigate class="text-sm text-ink-muted hover:text-ink">{{ __('store.auth.forgot_link') }}</a>
            </div>
            <input id="login-password" type="password" wire:model="password" autocomplete="current-password" required class="store-input" @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror>
            @error('password') <p id="login-password-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-3 text-sm">
            <input type="checkbox" wire:model="remember" class="size-4 accent-accent">
            {{ __('store.auth.remember') }}
        </label>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="login">{{ __('store.auth.login_submit') }}</x-button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" wire:navigate class="store-link text-ink-muted hover:text-ink">{{ __('store.auth.code_login_link') }}</a>
        </p>

        <p class="text-center text-sm text-ink-muted">
            {{ __('store.auth.no_account') }} <a href="{{ route('register') }}" wire:navigate class="store-link text-ink">{{ __('store.auth.register_link') }}</a>
        </p>
    </form>
</x-auth-card>
