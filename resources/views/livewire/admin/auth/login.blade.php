<div class="admin-card bg-surface shadow-[0_1px_2px_rgb(0_0_0/0.04)]">
    <img src="{{ asset('images/brand/wordmark-black.png') }}" alt="Neoskara" width="450" height="84" class="mb-8 h-auto w-36">

    <h1 class="mb-6 text-2xl">{{ __('admin.auth.heading') }}</h1>

    <form wire:submit="login" class="space-y-5" novalidate>
        <div>
            <label for="email" class="form-label">{{ __('admin.auth.email') }}</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="username"
                required
                autofocus
                class="form-input"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            <x-admin.field-error for="email" />
        </div>

        <div>
            <label for="password" class="form-label">{{ __('admin.auth.password') }}</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                required
                class="form-input"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            <x-admin.field-error for="password" />
        </div>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">{{ __('admin.auth.submit') }}</span>
            <span wire:loading wire:target="login">{{ __('admin.saving') }}</span>
        </x-button>
    </form>
</div>
