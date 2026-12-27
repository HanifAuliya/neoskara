<div>
    @if ($sent)
        <p role="status" class="border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ __('store.newsletter.check_email') }}</p>
    @else
        <form wire:submit="subscribe" class="flex flex-wrap gap-2.5" novalidate>
            <label for="{{ $inputId }}" class="sr-only">{{ __('store.newsletter.email') }}</label>
            <input
                id="{{ $inputId }}"
                type="email"
                wire:model="email"
                required
                autocomplete="email"
                placeholder="{{ __('store.newsletter.placeholder') }}"
                class="min-h-12 flex-[1_1_220px] rounded-(--radius-field) border border-line bg-surface-raised px-4 placeholder:text-ink-subtle focus:border-ink aria-invalid:border-accent"
                @error('email') aria-invalid="true" aria-describedby="{{ $inputId }}-error" @enderror
            >
            {{-- Jebakan bot, tidak terlihat dan tidak bisa difokus. --}}
            <div class="hidden" aria-hidden="true">
                <input type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="subscribe">{{ __('store.newsletter.submit') }}</x-button>
            @error('email') <p id="{{ $inputId }}-error" class="basis-full text-sm font-semibold text-flame">{{ $message }}</p> @enderror
            <p class="basis-full text-xs text-ink-subtle">{{ __('store.newsletter.consent_note') }}</p>
        </form>
    @endif
</div>
