@props(['variant' => 'neutral'])

@php
    $variants = [
        'neutral' => 'bg-surface-muted text-ink',
        'dark' => 'bg-ink text-surface',
        'accent' => 'bg-accent text-on-accent',
        'outline' => 'border border-line bg-surface text-ink-muted',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wider', $variants[$variant] ?? $variants['neutral']]) }}>
    {{ $slot }}
</span>
