@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $photos = array_values(array_filter($content['photos'], fn (array $photo): bool => filled($photo['src'])));
    $mediaLast = ($s['media_position'] ?? 'left') === 'right';
    $cta = $content['cta'];
@endphp

{{-- Satu tema rilis: foto yang bisa digeser (panah & sapuan) dan penjelasannya. --}}
<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-12 md:py-20'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s, 'grid items-center gap-8 md:gap-14 lg:gap-20 '.($mediaLast ? 'md:grid-cols-[1fr_1.25fr]' : 'md:grid-cols-[1.25fr_1fr]')) }}">
        <div
            @class(['relative', 'md:order-last' => $mediaLast])
            x-data="{
                index: 0,
                count: {{ count($photos) }},
                go(step) {
                    this.index = (this.index + step + this.count) % this.count
                    const slide = this.$refs.track.children[this.index]
                    this.$refs.track.scrollTo({ left: slide.offsetLeft, behavior: 'smooth' })
                },
                sync() {
                    const width = this.$refs.track.clientWidth
                    this.index = Math.round(this.$refs.track.scrollLeft / width)
                },
            }"
            data-reveal
        >
            <ul x-ref="track" x-on:scroll.debounce.80ms="sync()" class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none]" aria-label="{{ $content['title'] }}">
                @foreach ($photos as $photo)
                    <li class="img-skeleton w-full flex-none snap-center">
                        <img
                            src="{{ \App\Support\PublicImage::url($photo['src']) }}"
                            @if ($srcset = \App\Support\PublicImage::srcset($photo['src'])) srcset="{{ $srcset }}" sizes="(min-width: 768px) 55vw, 100vw" @endif
                            alt="{{ $photo['alt'] }}"
                            loading="lazy"
                            decoding="async"
                            style="object-position: {{ \App\Support\ImageFocus::toCss($photo['focus'] ?? null) }}"
                            class="block aspect-[16/10] w-full object-contain"
                        >
                    </li>
                @endforeach
            </ul>
            @if (count($photos) > 1)
                <div class="mt-4 flex items-center justify-between gap-4">
                    <div class="flex gap-1.5" aria-hidden="true">
                        @foreach ($photos as $photo)
                            <span class="h-0.5 w-6 bg-line transition-colors duration-300" x-bind:class="index === {{ $loop->index }} && '!bg-ink'"></span>
                        @endforeach
                    </div>
                    <div class="flex gap-2">
                        <button type="button" x-on:click="go(-1)" class="grid size-11 place-items-center rounded-full border border-line transition-colors hover:border-ink hover:bg-ink hover:text-surface" aria-label="{{ __('store.archive.previous') }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m15 5-7 7 7 7" /></svg>
                        </button>
                        <button type="button" x-on:click="go(1)" class="grid size-11 place-items-center rounded-full border border-line transition-colors hover:border-ink hover:bg-ink hover:text-surface" aria-label="{{ __('store.archive.next') }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <div data-reveal style="--reveal-delay: 120ms">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <x-kicker>{{ $content['label'] }}</x-kicker>
                @if (filled($content['released']))
                    <span class="text-xs tracking-[0.14em] text-ink-muted uppercase">{{ $content['released'] }}</span>
                @endif
            </div>
            <h2 id="{{ $headingId }}" class="mt-3 {{ BlockLayout::title($s, 'text-[clamp(2.25rem,5vw,4.25rem)]') }}">{{ $content['title'] }}</h2>
            @if (filled($content['body']))
                <div class="mt-6 space-y-4 leading-relaxed text-ink-muted">
                    @foreach (array_filter(preg_split('/\R{2,}/', trim($content['body'])) ?: [], 'filled') as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            @endif
            @if (filled($cta['label']) && filled($cta['href']))
                <x-button :href="$cta['href']" variant="outline" class="mt-8">{{ $cta['label'] }}</x-button>
            @endif
        </div>
    </div>
</section>
