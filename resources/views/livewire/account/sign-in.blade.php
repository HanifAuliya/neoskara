<x-auth-card :title="__('store.auth.signin_title')" :intro="$sentTo === null ? __('store.auth.signin_intro') : null">
    @if ($loginError)
        <div role="alert" class="mb-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $loginError }}</div>
    @endif

    @if ($sentTo === null)
        <div class="space-y-6">
            @if ($googleEnabled)
                <form method="POST" action="{{ route('login.google') }}" data-google-login>
                    @csrf
                    <input type="hidden" name="marketing_consent" x-data x-bind:value="$wire.marketingConsent ? '1' : '0'" value="0">
                    <x-button type="submit" variant="light" class="w-full normal-case tracking-normal">
                        <svg aria-hidden="true" viewBox="0 0 48 48" class="size-5 shrink-0">
                            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
                            <path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
                        </svg>
                        {{ __('store.auth.google_button') }}
                    </x-button>
                </form>

                <div class="flex items-center gap-4 text-xs tracking-[0.14em] text-ink-muted uppercase" aria-hidden="true">
                    <span class="h-px flex-1 bg-line"></span>
                    {{ __('store.auth.or') }}
                    <span class="h-px flex-1 bg-line"></span>
                </div>
            @endif

            <form wire:submit="sendCode" class="space-y-5" novalidate>
                <div>
                    <label for="signin-email" class="sr-only">{{ __('store.auth.email') }}</label>
                    <div class="relative">
                        <input id="signin-email" type="email" wire:model="email" autocomplete="email" inputmode="email" required autofocus
                            placeholder="{{ __('store.auth.email_placeholder') }}"
                            class="store-input pr-14" @error('email') aria-invalid="true" aria-describedby="signin-email-error" @enderror>
                        <button type="submit" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-ink-muted transition-colors hover:text-ink disabled:opacity-50"
                            aria-label="{{ __('store.auth.send_code') }}" wire:loading.attr="disabled" wire:target="sendCode">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" wire:loading.remove wire:target="sendCode"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5 animate-spin" wire:loading wire:target="sendCode"><path d="M12 3a9 9 0 1 0 9 9" stroke-linecap="round"/></svg>
                        </button>
                    </div>
                    @error('email') <p id="signin-email-error" class="store-error">{{ $message }}</p> @enderror
                </div>

                <label class="flex cursor-pointer items-start gap-3 text-sm">
                    <input type="checkbox" wire:model="marketingConsent" class="mt-0.5 size-4 shrink-0 accent-accent" data-marketing-consent>
                    <span>{{ __('store.auth.signin_marketing_consent') }}</span>
                </label>
            </form>

            <p class="text-sm text-ink-muted">
                {!! str_replace(':link', '<a href="'.e($termsUrl).'" class="store-link text-ink">'.e(__('store.auth.terms_link')).'</a>', e(trans('store.auth.terms_notice'))) !!}
            </p>

            <p class="border-t border-line pt-6 text-center text-sm">
                <a href="{{ route('login.password') }}" wire:navigate class="store-link text-ink-muted hover:text-ink">{{ __('store.auth.password_login_link') }}</a>
            </p>
        </div>
    @else
        <form wire:submit="verifyCode" class="space-y-5" novalidate>
            <p class="text-ink-muted">{{ __('store.auth.code_sent', ['email' => $sentTo, 'minutes' => $minutes]) }}</p>

            @if (session('code_status'))
                <p role="status" class="text-sm">{{ session('code_status') }}</p>
            @endif

            <div>
                <label for="signin-code" class="store-label">{{ __('store.auth.code_label') }}</label>
                <input id="signin-code" type="text" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required autofocus
                    class="store-input text-center font-mono text-2xl tracking-[0.5em]" @error('code') aria-invalid="true" aria-describedby="signin-code-error" @enderror>
                @error('code') <p id="signin-code-error" class="store-error">{{ $message }}</p> @enderror
                @error('email') <p class="store-error">{{ $message }}</p> @enderror
            </div>

            <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="verifyCode">{{ __('store.auth.code_submit') }}</x-button>

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <button type="button" wire:click="changeEmail" class="store-link text-ink-muted hover:text-ink">{{ __('store.auth.code_change_email') }}</button>
                <button type="button" wire:click="resendCode" wire:loading.attr="disabled" wire:target="resendCode" class="store-link text-ink-muted hover:text-ink">{{ __('store.auth.code_resend') }}</button>
            </div>
        </form>
    @endif
</x-auth-card>
