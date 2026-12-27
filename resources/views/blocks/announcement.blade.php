@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
@endphp

<div {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-2.5', 'bg-accent').' '.BlockLayout::align($s).' px-4 text-[11px] tracking-[0.1em] text-on-accent uppercase sm:text-xs sm:tracking-[0.16em]']) }}>
    @if (filled($content['href']))
        <a href="{{ $content['href'] }}" class="hover:underline">
            {{ $content['text'] }} @if (filled($content['highlight']))<strong class="font-extrabold">{{ $content['highlight'] }}</strong>@endif {{ $content['suffix'] }} <span aria-hidden="true">→</span>
        </a>
    @else
        <p>{{ $content['text'] }} @if (filled($content['highlight']))<strong class="font-extrabold">{{ $content['highlight'] }}</strong>@endif {{ $content['suffix'] }}</p>
    @endif
</div>
