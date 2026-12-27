<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0b0b0c">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ isset($title) ? $title.' | '.__('admin.brand') : __('admin.brand') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-surface font-sans" x-data="{ menuOpen: false }" x-on:keydown.escape.window="menuOpen = false">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-4 focus:z-[100] focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-surface">
            {{ __('admin.skip_to_content') }}
        </a>

        {{-- Bar atas di layar kecil. --}}
        <header class="sticky top-0 z-40 flex h-14 items-center justify-between border-b border-line bg-surface/90 px-4 backdrop-blur lg:hidden">
            <a href="{{ route('admin.dashboard') }}" class="text-xs font-extrabold tracking-[0.2em] uppercase">{{ __('admin.brand') }}</a>
            <button
                type="button"
                class="inline-grid size-10 place-items-center rounded-full hover:bg-ink/10"
                x-on:click="menuOpen = !menuOpen"
                x-bind:aria-expanded="menuOpen.toString()"
                x-bind:aria-label="menuOpen ? @js(__('admin.nav.close_menu')) : @js(__('admin.nav.open_menu'))"
                aria-controls="admin-sidebar"
                aria-expanded="false"
                aria-label="{{ __('admin.nav.open_menu') }}"
            >
                <svg viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 6h14M3 10h14M3 14h14" /></svg>
            </button>
        </header>

        <div class="lg:flex">
            <div x-show="menuOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-surface-deep/70 lg:hidden" x-on:click="menuOpen = false"></div>

            <x-admin.sidebar />

            <main id="main-content" class="min-w-0 flex-1 px-4 py-6 sm:px-8 lg:px-10 lg:py-10">
                @if (session('status'))
                    <div role="status" class="mb-6 border border-flame/40 bg-ember/60 px-4 py-3 text-sm">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>

        @livewireScripts
    </body>
</html>
