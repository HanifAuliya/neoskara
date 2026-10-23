@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-ink text-surface hover:bg-ink/85 disabled:bg-ink-subtle',
        'secondary' => 'border border-ink bg-surface text-ink hover:bg-surface-muted disabled:border-line disabled:text-ink-subtle',
        'ghost' => 'bg-transparent text-ink hover:bg-surface-muted disabled:text-ink-subtle',
        'accent' => 'bg-accent text-on-accent hover:bg-accent-hover disabled:bg-ink-subtle',
    ];

    $sizes = [
        'sm' => 'h-9 px-4 text-xs',
        'md' => 'h-11 px-6 text-sm',
        'lg' => 'h-12 px-8 text-sm',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center gap-2 font-semibold uppercase tracking-wider transition-colors disabled:cursor-not-allowed',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
