<x-auth-card :title="__('store.auth.verify_title')" :intro="__('store.auth.verify_text', ['email' => $email])">
    @if ($message)
        <div role="status" class="mb-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ $message }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-4">
        <x-button wire:click="resend" wire:loading.attr="disabled" wire:target="resend">{{ __('store.auth.verify_resend') }}</x-button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="store-link text-sm text-ink-muted">{{ __('store.auth.logout') }}</button>
        </form>
    </div>
</x-auth-card>
