@php
    use App\Support\BlockLayout;

    $s = $block['settings'];
@endphp

{{-- Teks berjalan, dekorasi saja; isinya diulang dua kali supaya animasi bersambung. --}}
<div {{ $attrs->merge(['class' => 'overflow-hidden '.BlockLayout::section($s, 'py-0'), 'aria-hidden' => 'true']) }}>
    <div class="animate-marquee flex w-max">
        @foreach ([1, 2] as $copy)
            @foreach ($block['content']['items'] as $item)
                <span
                    @class([
                        'font-condensed inline-flex items-center gap-8 py-4.5 pl-8 text-[clamp(1.375rem,2.6vw,2.125rem)] font-extrabold whitespace-nowrap uppercase after:size-2.5 after:rounded-full after:bg-accent',
                        'text-outline' => $loop->odd,
                    ])
                >{{ $item }}</span>
            @endforeach
        @endforeach
    </div>
</div>
