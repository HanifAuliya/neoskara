@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'btn-primary border-transparent bg-accent text-on-accent hover:bg-accent-hover disabled:bg-ink-subtle',
        'outline' => 'border-ink text-ink hover:bg-ink hover:text-surface disabled:border-line disabled:text-ink-subtle',
        'light' => 'border-transparent bg-ink text-surface hover:bg-accent hover:text-on-accent disabled:bg-ink-subtle',
        'ghost' => 'border-transparent text-ink hover:bg-ink/10 disabled:text-ink-subtle',
    ];

    $sizes = [
        'sm' => 'min-h-10 px-4 text-xs',
        'md' => 'min-h-12 px-7 text-[13px]',
        'lg' => 'min-h-14 px-8 text-sm',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center gap-2 rounded-(--radius-button) border font-bold tracking-[0.14em] uppercase transition-[color,background-color,border-color,transform] duration-300 ease-brand active:scale-[0.98] disabled:cursor-not-allowed',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
