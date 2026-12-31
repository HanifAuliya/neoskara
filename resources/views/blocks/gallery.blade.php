@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $photos = array_values(array_filter($content['photos'], fn (array $photo): bool => filled($photo['src'])));
    $cta = $content['cta'];
@endphp

{{-- Galeri foto (pelanggan & komunitas): petak rapat seukuran, judul dan ajakan di bawah seperti mockup Community. --}}
<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-10 md:py-16'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <ul class="grid grid-cols-2 gap-1 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($photos as $photo)
                <li class="img-skeleton group relative overflow-hidden" data-reveal="photo" style="--reveal-delay: {{ ($loop->index % 5) * 70 }}ms">
                    <img
                        src="{{ \App\Support\PublicImage::url($photo['src']) }}"
                        @if ($srcset = \App\Support\PublicImage::srcset($photo['src'])) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 20vw, (min-width: 640px) 33vw, 50vw" @endif
                        alt="{{ $photo['alt'] }}"
                        loading="lazy"
                        decoding="async"
                        style="object-position: {{ \App\Support\ImageFocus::toCss($photo['focus'] ?? null) }}"
                        class="block aspect-[5/8] w-full object-cover transition-transform duration-700 ease-brand group-hover:scale-[1.03]"
                    >
                    @if (filled($photo['caption']))
                        <span class="pointer-events-none absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent px-3 pt-8 pb-2.5 text-[11px] font-semibold tracking-[0.12em] text-white uppercase opacity-0 transition-opacity duration-300 group-hover:opacity-100">{{ $photo['caption'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>

        <header class="mt-6 grid gap-3 md:mt-8 md:grid-cols-[1fr_auto] md:items-end" data-reveal>
            <div>
                <x-kicker>{{ $content['kicker'] }}</x-kicker>
                <h2 id="{{ $headingId }}" class="mt-1 font-display-serif text-[clamp(2.25rem,5vw,3.75rem)] leading-none font-medium" data-reveal="title" style="--reveal-delay: 120ms">{{ $content['title'] }}</h2>
            </div>
            @if (filled($content['text']))
                <p class="block-measure max-w-md text-sm text-ink-muted md:text-right">{{ $content['text'] }}</p>
            @endif
        </header>

        @if (filled($cta['label']) && filled($cta['href']))
            <div class="mt-12 text-center md:mt-16" data-reveal>
                <p class="text-xs font-bold tracking-[0.2em] text-accent uppercase">{{ __('store.story.find_us') }}</p>
                <a href="{{ $cta['href'] }}" @if (str_starts_with($cta['href'], 'http')) target="_blank" rel="noopener" @endif class="mt-2 inline-block text-xl underline-offset-6 hover:underline md:text-2xl">{{ $cta['label'] }}</a>
            </div>
        @endif
    </div>
</section>
