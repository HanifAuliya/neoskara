<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0b0b0c">
        <meta name="description" content="{{ $description ?? __('store.meta_description') }}">
        @if ($siteRegions['header']['editing'])
            <meta name="robots" content="noindex, nofollow">
        @endif

        <title>{{ isset($title) ? $title.' | '.config('app.name') : config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col font-sans">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-4 focus:z-[100] focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-surface">
            {{ __('store.skip_to_content') }}
        </a>

        @include('blocks.list', [...$siteRegions['header'], 'prefix' => 'header-', 'region' => 'header'])

        <main id="main-content" class="flex-1">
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
