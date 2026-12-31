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
    <body class="grid min-h-screen place-items-center bg-surface-raised px-4 py-12 font-sans">
        <main id="main-content" class="w-full max-w-sm">
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
