@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    // {tahun} diganti tahun berjalan supaya teks hak cipta tidak perlu diubah tiap tahun.
    $fill = fn (string $text): string => str_replace('{tahun}', (string) now()->year, $text);
    $justify = match ($s['align']) {
        'center' => 'justify-center text-center',
        'right' => 'justify-end',
        default => 'justify-between',
    };
@endphp

{{-- Garis atas dipasang di dalam container (selebar isi), bukan selebar layar. --}}
<div {{ $attrs->merge(['class' => BlockLayout::section([...$s, 'border' => 'none'], 'pt-12 pb-7', 'tone-dark bg-surface').' text-xs tracking-[0.08em] text-ink-muted uppercase']) }}>
    <div class="{{ BlockLayout::inner(['width' => $s['width']], 'flex flex-wrap gap-2 pt-5 '.BlockLayout::border($s).' '.$justify) }}">
        @if (filled($content['left']))
            <p>{{ $fill($content['left']) }}</p>
        @endif
        @if (filled($content['right']))
            <p>{{ $fill($content['right']) }}</p>
        @endif
    </div>
</div>
