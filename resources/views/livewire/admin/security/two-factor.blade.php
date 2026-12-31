<div>
    <x-admin.page-header :title="__('admin.two_factor.title')" />

    <div class="grid max-w-3xl gap-6">
        @if ($recoveryCodes !== [])
            <section class="admin-card" aria-labelledby="recovery-codes">
                <h2 id="recovery-codes" class="admin-heading mb-3">{{ __('admin.two_factor.codes_heading') }}</h2>
                <p class="mb-5 text-sm text-ink-muted">{{ __('admin.two_factor.codes_help') }}</p>

                <ol class="mb-6 grid gap-2 font-mono text-base sm:grid-cols-2" x-ref="codes">
                    @foreach ($recoveryCodes as $recoveryCode)
                        <li class="border border-line px-3 py-2 tracking-[0.15em]">{{ $recoveryCode }}</li>
                    @endforeach
                </ol>

                <div class="flex flex-wrap gap-3" x-data="{ copied: false }">
                    <x-button
                        variant="outline"
                        size="sm"
                        x-on:click="navigator.clipboard.writeText(@js(implode(PHP_EOL, $recoveryCodes))); copied = true"
                    >
                        <span x-show="! copied">{{ __('admin.two_factor.copy') }}</span>
                        <span x-show="copied" x-cloak>{{ __('admin.two_factor.copied') }}</span>
                    </x-button>
                    <x-button variant="outline" size="sm" x-on:click="window.print()">{{ __('admin.two_factor.print') }}</x-button>
                    <x-button size="sm" wire:click="hideCodes">{{ __('admin.two_factor.saved_codes') }}</x-button>
                </div>
            </section>
        @endif

        @if ($setup !== null)
            <section class="admin-card" aria-labelledby="setup-heading">
                <h2 id="setup-heading" class="admin-heading mb-3">
                    {{ $changing ? __('admin.two_factor.change_heading') : __('admin.two_factor.setup_heading') }}
                </h2>
                @unless ($admin->hasTwoFactorEnabled())
                    <p class="mb-5 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ __('admin.two_factor.required_notice') }}</p>
                @endunless

                <ol class="mb-6 list-decimal space-y-2 pl-5 text-sm text-ink-muted">
                    <li>{{ __('admin.two_factor.step_install') }}</li>
                    <li>{{ __('admin.two_factor.step_scan') }}</li>
                    <li>{{ __('admin.two_factor.step_code') }}</li>
                </ol>

                <div class="mb-6 flex flex-wrap items-start gap-6">
                    <div class="w-[200px] shrink-0 bg-white p-1" role="img" aria-label="{{ __('admin.two_factor.qr_label') }}">
                        {!! $setup['qr'] !!}
                    </div>
                    <div class="min-w-0 text-sm">
                        <p class="mb-2 text-ink-muted">{{ __('admin.two_factor.manual_key') }}</p>
                        <p class="font-mono text-base tracking-[0.15em] break-all select-all">{{ $setup['secret'] }}</p>
                    </div>
                </div>

                <form wire:submit="confirm" class="flex flex-wrap items-end gap-3" novalidate>
                    <div class="w-48">
                        <label for="setupCode" class="form-label">{{ __('admin.two_factor.code') }}</label>
                        <input
                            id="setupCode"
                            type="text"
                            wire:model="setupCode"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="7"
                            placeholder="123456"
                            class="form-input tracking-[0.3em]"
                            @error('setupCode') aria-invalid="true" aria-describedby="setupCode-error" @enderror
                        >
                    </div>
                    <x-button type="submit" wire:loading.attr="disabled">{{ __('admin.two_factor.activate') }}</x-button>
                    @if ($changing)
                        <x-button variant="ghost" wire:click="cancelChange">{{ __('admin.cancel') }}</x-button>
                    @endif
                </form>
                <x-admin.field-error for="setupCode" />
            </section>
        @endif

        @if ($admin->hasTwoFactorEnabled() && ! $changing)
            <section class="admin-card" aria-labelledby="status-heading">
                <h2 id="status-heading" class="admin-heading mb-3">{{ __('admin.two_factor.status_heading') }}</h2>
                <dl class="mb-6 divide-y divide-line/60 text-sm">
                    <div class="grid gap-1 py-3 sm:grid-cols-[14rem_1fr]">
                        <dt class="text-ink-muted">{{ __('admin.two_factor.active_since') }}</dt>
                        <dd>{{ $admin->two_factor_confirmed_at?->translatedFormat('j M Y, H:i') }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[14rem_1fr]">
                        <dt class="text-ink-muted">{{ __('admin.two_factor.codes_left') }}</dt>
                        <dd @class(['text-flame font-bold' => $admin->recoveryCodesLeft() <= 2])>{{ $admin->recoveryCodesLeft() }} / {{ \App\Support\TwoFactor\RecoveryCodes::COUNT }}</dd>
                    </div>
                </dl>

                <p class="mb-4 text-sm text-ink-muted">{{ __('admin.two_factor.manage_help') }}</p>

                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-56">
                        <label for="code" class="form-label">{{ __('admin.two_factor.current_code') }}</label>
                        <input
                            id="code"
                            type="text"
                            wire:model="code"
                            autocomplete="one-time-code"
                            placeholder="123456"
                            class="form-input tracking-[0.2em]"
                            @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                        >
                    </div>
                    <x-button variant="outline" wire:click="regenerate" wire:loading.attr="disabled">{{ __('admin.two_factor.regenerate') }}</x-button>
                    <x-button variant="outline" wire:click="startChange" wire:loading.attr="disabled">{{ __('admin.two_factor.change_phone') }}</x-button>
                </div>
                <x-admin.field-error for="code" />

                <p class="mt-6 text-xs text-ink-muted">{{ __('admin.two_factor.lost_help') }}</p>
            </section>
        @endif
    </div>
</div>
