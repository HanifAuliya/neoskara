@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $photos = array_values(array_filter($content['photos'], fn (array $photo): bool => filled($photo['src'])));
    $cta = $content['cta'];
@endphp

{{-- Galeri foto (pelanggan & komunitas): kolom bertingkat supaya foto potret/lanskap tetap utuh. --}}
<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-14 md:py-24'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <header class="mb-8 grid gap-4 md:mb-12 md:grid-cols-[1fr_auto] md:items-end" data-reveal>
            <div>
                <x-kicker>{{ $content['kicker'] }}</x-kicker>
                <h2 id="{{ $headingId }}" class="mt-2.5 {{ BlockLayout::title($s, 'text-[clamp(2.75rem,7vw,6rem)]') }}">{{ $content['title'] }}</h2>
            </div>
            @if (filled($content['text']))
                <p class="block-measure max-w-md text-ink-muted md:text-right">{{ $content['text'] }}</p>
            @endif
        </header>

        <ul class="columns-2 gap-2 sm:gap-3 md:columns-3 lg:columns-4 xl:columns-5">
            @foreach ($photos as $photo)
                <li class="group relative mb-2 break-inside-avoid overflow-hidden sm:mb-3" data-reveal style="--reveal-delay: {{ ($loop->index % 5) * 70 }}ms">
                    <img
                        src="{{ \App\Support\PublicImage::url($photo['src']) }}"
                        alt="{{ $photo['alt'] }}"
                        loading="lazy"
                        decoding="async"
                        class="block h-auto w-full transition-transform duration-700 ease-brand group-hover:scale-[1.03]"
                    >
                    @if (filled($photo['caption']))
                        <span class="pointer-events-none absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent px-3 pt-8 pb-2.5 text-[11px] font-semibold tracking-[0.12em] text-white uppercase opacity-0 transition-opacity duration-300 group-hover:opacity-100">{{ $photo['caption'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>

        @if (filled($cta['label']) && filled($cta['href']))
            <div class="mt-10 text-center md:mt-14" data-reveal>
                <p class="text-xs font-bold tracking-[0.2em] text-accent uppercase">{{ __('store.story.find_us') }}</p>
                <a href="{{ $cta['href'] }}" @if (str_starts_with($cta['href'], 'http')) target="_blank" rel="noopener" @endif class="mt-2 inline-block text-xl underline-offset-6 hover:underline md:text-2xl">{{ $cta['label'] }}</a>
            </div>
        @endif
    </div>
</section>
