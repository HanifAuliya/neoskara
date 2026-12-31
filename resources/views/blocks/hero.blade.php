@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $media = BlockLayout::media($s, 'md:grid-cols-2');
@endphp

@if ($media['background'])
    @php
        // Judul kosong = banner foto saja dengan tombol di tengah bawah (judul tetap ada untuk pembaca layar).
        $minimal = blank($content['title']);
        $buttons = array_values(array_filter([$content['primary'], $content['secondary']], fn (array $link): bool => filled($link['label']) && filled($link['href'])));
    @endphp
    {{-- Banner lebar: foto memenuhi layar (foto kedua berdampingan mulai tablet). Selalu bernada gelap karena di atas foto. --}}
    <section {{ $attrs->merge(['class' => 'hero-banner tone-dark relative isolate flex overflow-hidden '.($minimal ? 'min-h-[78svh] items-end justify-center md:min-h-[min(82svh,54rem)] ' : 'min-h-[92svh] items-end md:min-h-[min(88svh,56rem)] ').BlockLayout::section($s, $minimal ? 'pt-24 pb-14 md:pb-20' : 'pt-28 pb-12 md:pt-36 md:pb-20'), 'aria-labelledby' => $headingId]) }}>
        <div @class(['hero-parallax absolute inset-0 -z-10 grid', 'md:grid-cols-2' => count($content['photos']) > 1]) aria-hidden="true">
            @foreach ($content['photos'] as $photo)
                <div @class(['relative overflow-hidden', 'hidden md:block' => ! $loop->first])>
                    <x-photo :photo="array_merge($photo, ['caption' => null])" fill :priority="$loop->first" class="hero-banner-photo" />
                </div>
            @endforeach
        </div>
        @if ($minimal)
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/60 via-black/10 to-black/0" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-surface via-surface/55 to-surface/15" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 hidden bg-linear-to-r from-surface/80 via-surface/30 to-transparent md:block" aria-hidden="true"></div>
        @endif

        <div class="{{ BlockLayout::inner($s, 'relative w-full') }}">
            @if ($minimal)
                <h1 id="{{ $headingId }}" class="sr-only">{{ config('app.name') }}</h1>
                @if (filled($content['lead']))
                    <p class="hero-intro mx-auto mb-6 max-w-xl text-center text-sm tracking-[0.04em] text-ink md:text-base" style="--intro-delay: 250ms">{{ $content['lead'] }}</p>
                @endif
                <div class="hero-intro block-actions flex flex-wrap justify-center gap-3" style="--intro-delay: 400ms">
                    @foreach ($buttons as $link)
                        {{-- Tombol garis putih di atas foto (mockup): foto tetap terlihat, tulisan tetap terbaca. --}}
                        <x-button :href="$link['href']" variant="outline" size="lg" class="min-w-44 rounded-md border-white/90 bg-black/35 text-white backdrop-blur-sm hover:border-white hover:bg-white hover:text-black">{{ $link['label'] }}</x-button>
                    @endforeach
                </div>
            @else
                <div class="block-measure max-w-3xl">
                    <div class="hero-intro" style="--intro-delay: 100ms"><x-kicker :parts="$content['kicker']" /></div>
                    <h1 id="{{ $headingId }}" class="mt-5 {{ BlockLayout::title($s, 'text-[clamp(3.5rem,10.5vw,10.5rem)]') }}">
                        <span class="hero-intro block" style="--intro-delay: 200ms">{{ $content['title'] }}</span>
                        @if (filled($content['title_outline']))
                            <span class="hero-intro text-outline block" style="--intro-delay: 320ms">{{ $content['title_outline'] }}</span>
                        @endif
                    </h1>
                    @if (filled($content['lead']))
                        <p class="hero-intro block-measure mt-6 max-w-[30em] text-base text-ink-muted lg:text-lg" style="--intro-delay: 460ms">{{ $content['lead'] }}</p>
                    @endif
                    <div class="hero-intro block-actions mt-8 flex flex-wrap gap-3" style="--intro-delay: 580ms">
                        @foreach ($buttons as $link)
                            <x-button :href="$link['href']" :variant="$loop->first ? 'primary' : 'outline'">{{ $link['label'] }}</x-button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if (filled($content['tag'] ?? null))
            <span class="absolute top-1/2 right-4 hidden -translate-y-1/2 text-[11px] tracking-[0.4em] text-ink-muted [writing-mode:vertical-rl] lg:right-8 lg:block" aria-hidden="true">{{ $content['tag'] }}</span>
        @endif
    </section>
@else
    <section {{ $attrs->merge(['class' => 'relative overflow-hidden '.BlockLayout::section($s, 'pt-8 pb-14 sm:pt-12 md:pt-18 md:pb-24'), 'aria-labelledby' => $headingId]) }}>
        <div class="{{ BlockLayout::inner($s, 'relative grid items-center gap-8 md:gap-12 lg:gap-18 '.$media['grid']) }}">
            <div class="{{ $media['text'] }}">
                <x-kicker :parts="$content['kicker']" />
                <h1 id="{{ $headingId }}" class="mt-5 {{ BlockLayout::title($s, 'text-[clamp(4rem,10.5vw,10.5rem)]') }}">
                    <span class="block">{{ $content['title'] }}</span>
                    @if (filled($content['title_outline']))
                        <span class="text-outline block">{{ $content['title_outline'] }}</span>
                    @endif
                </h1>
                @if (filled($content['lead']))
                    <p class="block-measure mt-7 max-w-[30em] text-base text-ink-muted lg:text-lg">{{ $content['lead'] }}</p>
                @endif
                <div class="block-actions mt-9 flex flex-wrap gap-3">
                    <x-button :href="$content['primary']['href']">{{ $content['primary']['label'] }}</x-button>
                    @if (filled($content['secondary']['label']) && filled($content['secondary']['href']))
                        <x-button :href="$content['secondary']['href']" variant="outline">{{ $content['secondary']['label'] }}</x-button>
                    @endif
                </div>
            </div>

            <div class="{{ $media['media'] }} relative grid grid-cols-[1.35fr_1fr] items-end gap-2.5 sm:gap-4">
                @foreach ($content['photos'] as $photo)
                    <x-photo :photo="$photo" :priority="$loop->first" :class="$loop->first ? '' : 'mb-[18%]'" />
                @endforeach
                @if (filled($content['tag'] ?? null))
                    <span class="absolute top-0 -right-7 hidden text-[11px] tracking-[0.4em] text-ink-muted [writing-mode:vertical-rl] lg:block" aria-hidden="true">{{ $content['tag'] }}</span>
                @endif
            </div>
        </div>
    </section>
@endif
