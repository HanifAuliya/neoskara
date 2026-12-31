@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $paragraphs = array_values(array_filter(preg_split('/\R{2,}/', trim($content['body'])) ?: [], 'filled'));
    $hasPhoto = filled($content['photo']['src']);
    $cta = $content['cta'];
@endphp

{{-- Cerita singkat (About Us): foto latar yang memudar ke warna latar, judul bergaya tulisan tangan, teks di tengah. --}}
<section {{ $attrs->merge(['class' => 'relative isolate overflow-hidden '.BlockLayout::section($s, 'pb-20 md:pb-32', 'tone-dark bg-surface'), 'aria-labelledby' => $headingId]) }}>
    @if ($hasPhoto)
        <div class="absolute inset-x-0 top-0 -z-10 h-[min(70svh,44rem)]" aria-hidden="true">
            <x-photo :photo="array_merge($content['photo'], ['caption' => null])" fill priority class="hero-banner-photo" />
            <div class="absolute inset-0 bg-linear-to-b from-surface/30 via-surface/55 to-surface"></div>
        </div>
    @endif

    <div class="{{ BlockLayout::inner($s, 'relative text-center '.($hasPhoto ? 'pt-[min(22svh,12rem)]' : 'pt-16 md:pt-28')) }}">
        <h2 id="{{ $headingId }}" class="hero-intro font-script text-accent {{ BlockLayout::title($s, 'text-[clamp(4.5rem,13vw,11rem)]') }} leading-[0.9] normal-case [text-shadow:0_2px_30px_rgb(0_0_0/0.35)]" style="--intro-delay: 120ms">{{ $content['title'] }}</h2>

        <div class="block-measure mx-auto mt-10 max-w-3xl space-y-5 text-[clamp(1rem,1.5vw,1.25rem)] leading-relaxed md:mt-14">
            @foreach ($paragraphs as $paragraph)
                <p data-reveal style="--reveal-delay: {{ $loop->index * 90 }}ms">{{ $paragraph }}</p>
            @endforeach
        </div>

        @if (filled($content['closing']))
            <p class="block-measure mx-auto mt-10 max-w-2xl text-lg font-semibold md:text-xl" data-reveal>{{ $content['closing'] }}</p>
        @endif

        @if (filled($cta['label']) && filled($cta['href']))
            <p class="mt-14 text-xs font-bold tracking-[0.2em] text-accent uppercase" data-reveal>{{ __('store.story.find_us') }}</p>
            <a href="{{ $cta['href'] }}" @if (str_starts_with($cta['href'], 'http')) target="_blank" rel="noopener" @endif class="mt-2 inline-block text-xl underline-offset-6 hover:underline md:text-2xl" data-reveal>{{ $cta['label'] }}</a>
        @endif
    </div>
</section>
