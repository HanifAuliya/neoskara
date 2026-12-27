@php
    $content = $block['content'];
    $mediaRight = ($block['settings']['media_side'] ?? 'left') === 'right';
@endphp

<section @if ($block['anchor']) id="{{ $block['anchor'] }}" @endif aria-labelledby="{{ $headingId }}" class="bg-surface-raised py-16 md:py-28 lg:py-32">
    <x-container class="grid items-center gap-8 md:grid-cols-[0.8fr_1.2fr] md:gap-16 lg:gap-24">
        <div
            @class(['grid aspect-square place-items-center bg-[repeating-linear-gradient(90deg,transparent_0_46px,rgb(241_236_228/0.04)_46px_48px),linear-gradient(160deg,#22325a,#121a2e)]', 'md:order-last' => $mediaRight])
            data-reveal
        >
            <x-tee-art class="w-[64%]" />
        </div>
        <div data-reveal>
            <x-kicker>{{ $content['kicker'] }}</x-kicker>
            <h2 id="{{ $headingId }}" class="mt-2.5 text-[clamp(3rem,7vw,6rem)]">{{ $content['title'] }}</h2>
            <p class="mt-5 mb-8 max-w-[34em] text-[17px] text-ink-muted">
                {{ $content['body_before'] }}
                @foreach ($content['handles'] as $handle)
                    <strong class="text-ink">{{ $handle }}</strong>{{ $loop->remaining > 1 ? ',' : ($loop->remaining === 1 ? ' '.__('store.and') : '.') }}
                @endforeach
                {{ $content['body_after'] }}
            </p>
            <x-button :href="$content['cta']['href']" variant="outline" target="_blank" rel="noopener">{{ $content['cta']['label'] }}</x-button>
        </div>
    </x-container>
</section>
