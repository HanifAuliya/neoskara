<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-button-style="{{ $siteTheme['button_style'] }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ $siteTheme['colors']['surface'] }}">
        <meta name="description" content="{{ $description ?? __('store.meta_description') }}">
        @if ($siteRegions['header']['editing'])
            <meta name="robots" content="noindex, nofollow">
        @endif

        <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ isset($title) ? $title.' | '.config('app.name') : config('app.name') }}">
        <meta property="og:description" content="{{ $description ?? __('store.meta_description') }}">
        <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
        <meta property="og:type" content="website">
        @include('seo.organization')
        @stack('head')

        <title>{{ isset($title) ? $title.' | '.config('app.name') : config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- Tema dari CMS. Semua nilai sudah divalidasi (hex & preset) di App\Support\Theme. --}}
        <style>{!! \App\Support\Theme::css($siteTheme) !!}</style>
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col font-sans">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-4 focus:z-[100] focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-surface">
            {{ __('store.skip_to_content') }}
        </a>

        @php
            // Pita berjalan dan navbar ikut menempel bersama saat digulir, seperti di mockup.
            $stickyHeader = collect($siteRegions['header']['blocks'])->contains(fn (array $block): bool => $block['type'] === 'navbar' && ($block['settings']['sticky'] ?? 'yes') === 'yes' && ($block['settings']['transparent'] ?? 'no') !== 'yes');
        @endphp
        <div @class(['sticky top-0 z-50' => $stickyHeader])>
            @include('blocks.list', [...$siteRegions['header'], 'prefix' => 'header-', 'region' => 'header'])
        </div>

        <main id="main-content" class="flex-1">
            @if (session('notice'))
                <x-container class="pt-6">
                    <div role="status" class="border border-flame/40 bg-notice px-4 py-3 text-sm">{{ session('notice') }}</div>
                </x-container>
            @endif
            {{ $slot }}
        </main>

        @include('blocks.list', [...$siteRegions['footer'], 'prefix' => 'footer-', 'region' => 'footer'])

        @if ($siteRegions['header']['editing'])
            @include('admin.preview-bridge')
        @endif

        {{-- Grain tipis di seluruh halaman, seperti foto feed @neoskara. --}}
        <div class="grain pointer-events-none fixed inset-0 z-[90] opacity-60" aria-hidden="true"></div>

        @livewireScripts
    </body>
</html>
