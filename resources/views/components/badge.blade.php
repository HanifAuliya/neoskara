@props(['variant' => 'accent'])

@php
    $variants = [
        'accent' => 'bg-accent text-on-accent',
        'dark' => 'bg-surface text-ink',
        'light' => 'bg-ink text-surface',
        'outline' => 'border border-line bg-surface/70 text-ink',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center px-2.5 py-1 text-[11px] font-bold tracking-[0.12em] uppercase', $variants[$variant] ?? $variants['accent']]) }}>
    {{ $slot }}
</span>
