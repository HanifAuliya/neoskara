@props(['title', 'intro' => null, 'kicker' => 'Neoskara'])

{{-- Kerangka halaman akun di toko: daftar, masuk, lupa password, newsletter. --}}
<x-container class="py-14 md:py-24">
    <div {{ $attributes->class('mx-auto w-full max-w-md') }}>
        <x-kicker>{{ $kicker }}</x-kicker>
        <h1 class="mt-2.5 text-[clamp(2.5rem,7vw,4rem)]">{{ $title }}</h1>
        @if (filled($intro))
            <p class="mt-3 text-ink-muted">{{ $intro }}</p>
        @endif

        @if (session('status'))
            <div role="status" class="mt-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif

        <div class="mt-8">
            {{ $slot }}
        </div>
    </div>
</x-container>
