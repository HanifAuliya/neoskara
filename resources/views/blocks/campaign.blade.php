@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $media = BlockLayout::media($s, 'md:grid-cols-[1.1fr_0.9fr]');
@endphp

<section {{ $attrs->merge([
    'aria-labelledby' => $headingId,
    'class' => 'relative overflow-hidden '.BlockLayout::section($s, 'py-18 md:py-36', 'bg-[radial-gradient(ellipse_at_80%_30%,rgb(243_154_43/0.16),transparent_55%),radial-gradient(ellipse_at_10%_90%,rgb(224_48_30/0.12),transparent_50%),linear-gradient(#0b0b0c,#170b06_40%,#0b0b0c)]'),
]) }}>
    @if ($media['background'])
        <x-photo :photo="$content['photo']" fill />
        <div class="absolute inset-0 bg-surface/70" aria-hidden="true"></div>
    @endif

    <div class="{{ BlockLayout::inner($s, 'relative grid items-center gap-8 md:gap-16 lg:gap-24 '.$media['grid']) }}">
        <div class="{{ $media['text'] }}" data-reveal>
            <x-kicker :parts="$content['kicker']" />
            <h2 id="{{ $headingId }}" class="mt-3.5 font-serif {{ BlockLayout::title($s, 'text-[clamp(3.25rem,8vw,7.5rem)]') }} leading-none font-bold tracking-[0.02em] [font-stretch:normal] [text-shadow:0_0_40px_rgb(243_154_43/0.25)]">
                {{ $content['title'] }}
            </h2>
            @if ($content['lines'] !== [])
                <ul class="mt-7 font-serif text-lg leading-normal text-ink/55 uppercase md:text-2xl" aria-label="{{ __('store.home.campaign_lines') }}">
                    @foreach ($content['lines'] as $line)
                        <li @class(['text-ink' => $loop->first])>{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-7 text-lg font-semibold md:text-[22px]">
                {{ $content['ask'] }} <em class="text-flame">{{ $content['ask_highlight'] }}</em> {{ $content['ask_end'] }}
            </p>
            <p class="block-measure mt-3 mb-8 max-w-[32em] text-ink-muted">{{ $content['body'] }}</p>
            <div class="block-actions flex flex-wrap gap-3">
                <x-button :href="$content['cta']['href']">{{ $content['cta']['label'] }}</x-button>
            </div>
        </div>

        @unless ($media['background'])
            <x-photo :photo="$content['photo']" ratio="aspect-[4/5.6]" @class([$media['media'], 'shadow-[0_30px_80px_-30px_rgb(243_154_43/0.25)]']) />
        @endunless
    </div>
</section>
