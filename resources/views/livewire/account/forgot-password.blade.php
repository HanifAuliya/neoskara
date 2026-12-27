<x-auth-card :title="__('store.auth.forgot_title')" :intro="__('store.auth.forgot_intro')">
    @if ($sent)
        <div role="status" class="mb-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ __('store.auth.forgot_sent') }}</div>
    @endif

    <form wire:submit="send" class="space-y-5" novalidate>
        <div>
            <label for="forgot-email" class="store-label">{{ __('store.auth.email') }}</label>
            <input id="forgot-email" type="email" wire:model="email" autocomplete="email" required class="store-input" @error('email') aria-invalid="true" aria-describedby="forgot-email-error" @enderror>
            @error('email') <p id="forgot-email-error" class="store-error">{{ $message }}</p> @enderror
        </div>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="send">{{ __('store.auth.forgot_submit') }}</x-button>

        <p class="text-center text-sm"><a href="{{ route('login') }}" wire:navigate class="store-link">{{ __('store.auth.login_link') }}</a></p>
    </form>
</x-auth-card>
