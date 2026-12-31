@props([
    'photo',
    'ratio' => 'aspect-[3/4.6]',
    'priority' => false,
    'fill' => false,
    'sizes' => '100vw',
])

{{-- Foto dengan keterangan dan titik fokus yang diatur dari CMS. Foto tanpa src (belum diunggah) tidak ditampilkan.
     `fill` = memenuhi induknya (latar blok), rasio diabaikan. --}}
@if (filled($photo['src'] ?? null))
<figure {{ $attributes->class(['img-skeleton grain m-0 overflow-hidden', 'relative' => ! $fill, 'absolute inset-0' => $fill]) }}>
    <img
        src="{{ \App\Support\PublicImage::url($photo['src']) }}"
        @if ($srcset = \App\Support\PublicImage::srcset($photo['src'])) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
        alt="{{ $photo['alt'] }}"
        @if ($priority) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        style="object-position: {{ \App\Support\ImageFocus::toCss($photo['focus'] ?? null) }}"
        @class(['block w-full object-cover contrast-105 saturate-90', 'h-full' => $fill, 'h-auto '.$ratio => ! $fill])
    >
    @if (filled($photo['caption'] ?? null))
        <figcaption class="absolute bottom-3 left-3 bg-surface/70 px-2 py-1 text-[11px] tracking-[0.12em] uppercase">
            {{ $photo['caption'] }}
        </figcaption>
    @endif
</figure>
@endif
