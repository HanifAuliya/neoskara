@php
    use App\Support\BlockLayout;

    $s = $block['settings'];
    $content = $block['content'];
    $ribbon = $content['style'] === 'ribbon';
    $icon = filled($content['icon']['src']) ? \App\Support\PublicImage::url($content['icon']['src']) : null;
@endphp

{{-- Teks berjalan, dekorasi saja; isinya diulang dua kali supaya animasi bersambung. --}}
<div {{ $attrs->merge(['class' => 'overflow-hidden '.BlockLayout::section($s, 'py-0', $ribbon ? 'bg-accent text-on-accent' : ''), 'aria-hidden' => 'true']) }}>
    <div @class(['flex w-max', 'animate-marquee' => ! $ribbon, 'animate-marquee-slow' => $ribbon])>
        @foreach (range(1, $ribbon ? 10 : 2) as $copy)
            @foreach ($content['items'] as $item)
                @if ($ribbon)
                    <span class="inline-flex items-center gap-3 py-2 pl-6 text-xs font-bold tracking-[0.16em] whitespace-nowrap uppercase sm:text-[13px]">
                        @if ($icon)
                            <img src="{{ $icon }}" alt="" class="h-3.5 w-auto" loading="lazy">
                        @endif
                        {{ $item }}
                    </span>
                @else
                    <span
                        @class([
                            'font-condensed inline-flex items-center gap-8 py-4.5 pl-8 text-[clamp(1.375rem,2.6vw,2.125rem)] font-extrabold whitespace-nowrap uppercase',
                            'after:size-2.5 after:rounded-full after:bg-accent' => ! $icon,
                            'text-outline' => $loop->odd,
                        ])
                    >{{ $item }}@if ($icon)<img src="{{ $icon }}" alt="" class="h-5 w-auto" loading="lazy">@endif</span>
                @endif
            @endforeach
        @endforeach
    </div>
</div>
