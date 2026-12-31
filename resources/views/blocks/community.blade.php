@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $media = BlockLayout::media($s, 'md:grid-cols-[0.8fr_1.2fr]');
    // Ilustrasi kaos ada di kiri secara bawaan; urutan kolom dibalik dari blok lain.
    $artLast = in_array($s['media_position'], ['right', 'bottom'], true);
    $art = 'grid aspect-square place-items-center bg-[repeating-linear-gradient(90deg,transparent_0_46px,rgb(241_236_228/0.04)_46px_48px),linear-gradient(160deg,#22325a,#121a2e)]';
@endphp

<section {{ $attrs->merge(['class' => 'relative overflow-hidden '.BlockLayout::section($s, 'py-16 md:py-28 lg:py-32', 'bg-surface-raised'), 'aria-labelledby' => $headingId]) }}>
    @if ($media['background'])
        <div class="absolute inset-0 opacity-40 {{ $art }}" aria-hidden="true"><x-tee-art class="w-[40%]" /></div>
    @endif

    <div @class([BlockLayout::inner($s, 'relative grid items-center gap-8 md:gap-16 lg:gap-24'), $s['media_position'] === 'right' ? 'md:grid-cols-[1.2fr_0.8fr]' : $media['grid']])>
        @unless ($media['background'])
            <div @class([$art, $media['media'], 'order-last' => $artLast, 'max-w-md' => in_array($s['media_position'], ['top', 'bottom'], true)]) data-reveal="photo">
                <x-tee-art class="w-[64%]" />
            </div>
        @endunless
        <div @class(['relative z-10' => $media['background']]) data-reveal>
            <x-kicker>{{ $content['kicker'] }}</x-kicker>
            <h2 id="{{ $headingId }}" class="mt-2.5 {{ BlockLayout::title($s, 'text-[clamp(3rem,7vw,6rem)]') }}">{{ $content['title'] }}</h2>
            <p class="block-measure mt-5 mb-8 max-w-[34em] text-[17px] text-ink-muted">
                {{ $content['body_before'] }}
                @foreach ($content['handles'] as $handle)
                    <strong class="text-ink">{{ $handle }}</strong>{{ $loop->remaining > 1 ? ',' : ($loop->remaining === 1 ? ' '.__('store.and') : '.') }}
                @endforeach
                {{ $content['body_after'] }}
            </p>
            <div class="block-actions flex flex-wrap gap-3">
                <x-button :href="$content['cta']['href']" variant="outline" target="_blank" rel="noopener">{{ $content['cta']['label'] }}</x-button>
            </div>
        </div>
    </div>
</section>
