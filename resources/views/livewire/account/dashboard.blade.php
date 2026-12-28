<x-container class="py-14 md:py-24">
    <div class="mx-auto w-full max-w-3xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <x-kicker>{{ __('store.account.greeting', ['name' => $user->name]) }}</x-kicker>
                <h1 class="mt-2.5 text-[clamp(2.5rem,7vw,4rem)]">{{ __('store.account.title') }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="outline" size="sm">{{ __('store.auth.logout') }}</x-button>
            </form>
        </div>

        @if (session('status'))
            <div role="status" class="mt-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        <div aria-live="polite">
            @if ($notice)
                <div role="status" wire:key="notice-{{ md5($notice) }}" class="mt-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $notice }}</div>
            @endif
        </div>

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="{{ __('store.account.menu') }}">
            <a href="{{ route('account') }}" aria-current="page" class="border border-ink bg-ink px-4 py-2 text-xs font-bold tracking-[0.12em] text-surface uppercase">{{ __('store.account.menu_profile') }}</a>
            <a href="{{ route('account.addresses') }}" wire:navigate class="border border-line px-4 py-2 text-xs font-bold tracking-[0.12em] uppercase hover:border-ink">{{ __('store.account.menu_addresses') }}</a>
            <a href="{{ route('cart') }}" wire:navigate class="border border-line px-4 py-2 text-xs font-bold tracking-[0.12em] uppercase hover:border-ink">{{ __('store.account.menu_cart') }}</a>
        </nav>

        <div class="mt-8 space-y-6">
            @include('livewire.account.partials.orders')

            <section class="flex flex-wrap items-center justify-between gap-4 border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-addresses">
                <div>
                    <h2 id="account-addresses" class="text-2xl">{{ __('store.account.addresses_title') }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ trans_choice('store.account.addresses_summary', $addressCount, ['count' => $addressCount]) }}</p>
                </div>
                <x-button :href="route('account.addresses')" wire:navigate size="sm" variant="outline">{{ __('store.account.addresses_manage') }}</x-button>
            </section>

            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-profile">
                <h2 id="account-profile" class="text-2xl">{{ __('store.account.profile') }}</h2>
                <form wire:submit="saveProfile" class="mt-5 space-y-5" novalidate>
                    <div>
                        <label for="account-name" class="store-label">{{ __('store.auth.name') }}</label>
                        <input id="account-name" type="text" wire:model="name" autocomplete="name" maxlength="120" required class="store-input" @error('name') aria-invalid="true" aria-describedby="account-name-error" @enderror>
                        @error('name') <p id="account-name-error" class="store-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <p class="store-label">{{ __('store.auth.email') }}</p>
                        <p>{{ $user->email }}</p>
                        <p class="mt-1.5 text-sm text-ink-subtle">{{ __('store.account.email_note') }}</p>
                    </div>
                    <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="saveProfile">{{ __('store.account.save') }}</x-button>
                </form>
            </section>

            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-marketing">
                <h2 id="account-marketing" class="text-2xl">{{ __('store.account.marketing_section') }}</h2>
                <label class="mt-5 flex cursor-pointer items-start gap-3">
                    <input type="checkbox" wire:model.live="marketing" class="mt-1 size-4 shrink-0 accent-accent">
                    <span>{{ __('store.auth.marketing_consent') }}</span>
                </label>
                <p class="mt-2 pl-7 text-sm text-ink-subtle">{{ $marketing ? __('store.account.marketing_on') : __('store.account.marketing_off') }}</p>
            </section>

            <section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-password">
                <h2 id="account-password" class="text-2xl">{{ __('store.account.password_section') }}</h2>
                <form wire:submit="changePassword" class="mt-5 space-y-5" novalidate>
                    @if ($user->hasPassword())
                    <div>
                        <label for="account-current-password" class="store-label">{{ __('store.account.current_password') }}</label>
                        <input id="account-current-password" type="password" wire:model="current_password" autocomplete="current-password" required class="store-input" @error('current_password') aria-invalid="true" aria-describedby="account-current-password-error" @enderror>
                        @error('current_password') <p id="account-current-password-error" class="store-error">{{ $message }}</p> @enderror
                    </div>
                    @else
                    <p class="text-sm text-ink-muted">{{ __('store.account.no_password_yet') }}</p>
                    @endif
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="account-new-password" class="store-label">{{ __('store.account.new_password') }}</label>
                            <input id="account-new-password" type="password" wire:model="password" autocomplete="new-password" required class="store-input" aria-describedby="account-password-help @error('password') account-password-error @enderror" @error('password') aria-invalid="true" @enderror>
                            @error('password') <p id="account-password-error" class="store-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="account-password-confirmation" class="store-label">{{ __('store.auth.password_confirmation') }}</label>
                            <input id="account-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="store-input">
                        </div>
                    </div>
                    <p id="account-password-help" class="text-sm text-ink-subtle">{{ __('store.auth.password_help') }}</p>
                    <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="changePassword">{{ __('store.account.save') }}</x-button>
                </form>
            </section>

            @unless ($user->isAdmin())
                <section class="border border-accent/50 bg-surface-raised p-5 sm:p-7" aria-labelledby="account-delete">
                    <h2 id="account-delete" class="text-2xl">{{ __('store.account.delete_section') }}</h2>
                    <p class="mt-3 text-ink-muted">{{ __('store.account.delete_text') }}</p>
                    <form wire:submit="deleteAccount" wire:confirm="{{ __('store.account.delete_confirm') }}" class="mt-5 space-y-5" novalidate>
                        <div>
                            <label for="account-delete-password" class="store-label">{{ $user->hasPassword() ? __('store.account.delete_confirm_label') : __('store.account.delete_confirm_email_label') }}</label>
                            <input id="account-delete-password" type="{{ $user->hasPassword() ? 'password' : 'email' }}" wire:model="delete_password" autocomplete="{{ $user->hasPassword() ? 'current-password' : 'off' }}" required class="store-input" @error('delete_password') aria-invalid="true" aria-describedby="account-delete-error" @enderror>
                            @error('delete_password') <p id="account-delete-error" class="store-error">{{ $message }}</p> @enderror
                        </div>
                        <x-button type="submit" size="sm" variant="outline" wire:loading.attr="disabled" wire:target="deleteAccount">{{ __('store.account.delete_submit') }}</x-button>
                    </form>
                </section>
            @endunless
        </div>
    </div>
</x-container>
