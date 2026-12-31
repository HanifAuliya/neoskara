<div class="admin-card">
    <img src="{{ asset('images/brand/logo-white.png') }}" alt="Neoskara" width="217" height="59" class="mb-8 h-auto w-36">

    <h1 class="mb-3 text-2xl">{{ __('admin.two_factor.challenge_heading') }}</h1>
    <p class="mb-6 text-sm text-ink-muted">
        {{ $useRecoveryCode ? __('admin.two_factor.challenge_recovery_help') : __('admin.two_factor.challenge_help') }}
    </p>

    <form wire:submit="verify" class="space-y-5" novalidate>
        <div>
            <label for="code" class="form-label">
                {{ $useRecoveryCode ? __('admin.two_factor.recovery_code') : __('admin.two_factor.code') }}
            </label>
            <input
                id="code"
                type="text"
                wire:model="code"
                @if ($useRecoveryCode)
                    autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XXXX"
                @else
                    inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="123456"
                @endif
                required
                autofocus
                class="form-input tracking-[0.3em]"
                @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
            >
            <x-admin.field-error for="code" />
        </div>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="verify">{{ __('admin.two_factor.verify') }}</span>
            <span wire:loading wire:target="verify">{{ __('admin.saving') }}</span>
        </x-button>
    </form>

    <div class="mt-6 flex flex-wrap justify-between gap-3 text-xs tracking-[0.12em] uppercase">
        <button type="button" wire:click="toggleRecovery" class="text-ink-muted hover:text-ink">
            {{ $useRecoveryCode ? __('admin.two_factor.use_app') : __('admin.two_factor.use_recovery') }}
        </button>
        <a href="{{ route('admin.login') }}" class="text-ink-muted hover:text-ink">{{ __('admin.two_factor.back_to_login') }}</a>
    </div>
</div>
