@php
    $content = $block['content'];
    $mediaLeft = ($block['settings']['media_side'] ?? 'right') === 'left';
@endphp

<section @if ($block['anchor']) id="{{ $block['anchor'] }}" @endif aria-labelledby="{{ $headingId }}" class="pt-8 pb-14 sm:pt-12 md:pt-18 md:pb-24">
    <x-container class="grid items-center gap-8 md:grid-cols-2 md:gap-12 lg:gap-18">
        <div @class(['md:order-last' => $mediaLeft])>
            <x-kicker :parts="$content['kicker']" />
            <h1 id="{{ $headingId }}" class="mt-5 text-[clamp(4rem,10.5vw,10.5rem)]">
                <span class="block">{{ $content['title'] }}</span>
                <span class="text-outline block">{{ $content['title_outline'] }}</span>
            </h1>
            <p class="mt-7 max-w-[30em] text-base text-ink-muted lg:text-lg">{{ $content['lead'] }}</p>
            <div class="mt-9 flex flex-wrap gap-3">
                <x-button :href="$content['primary']['href']">{{ $content['primary']['label'] }}</x-button>
                <x-button :href="$content['secondary']['href']" variant="outline">{{ $content['secondary']['label'] }}</x-button>
            </div>
        </div>

        <div class="relative grid grid-cols-[1.35fr_1fr] items-end gap-2.5 sm:gap-4">
            @foreach ($content['photos'] as $photo)
                <x-photo :photo="$photo" :priority="$loop->first" :class="$loop->first ? '' : 'mb-[18%]'" />
            @endforeach
            @if (filled($content['tag'] ?? null))
                <span class="absolute top-0 -right-7 hidden text-[11px] tracking-[0.4em] text-ink-muted [writing-mode:vertical-rl] lg:block" aria-hidden="true">{{ $content['tag'] }}</span>
            @endif
        </div>
    </x-container>
</section>
