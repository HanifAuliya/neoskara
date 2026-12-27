@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];

    // Ilustrasi kecil di pojok kartu, dibuat dari CSS supaya ringan.
    $icons = [
        'apam' => 'rounded-full bg-[radial-gradient(circle_at_50%_38%,#f6e2b8_0_22%,transparent_23%),radial-gradient(circle_at_50%_50%,#c98a3d_0_62%,transparent_63%)]',
        'meratus' => 'bg-[linear-gradient(135deg,transparent_50%,#3d5a3a_50%),linear-gradient(225deg,transparent_50%,#2c4329_50%)] bg-[length:50%_70%] bg-[position:0_100%,100%_100%] bg-no-repeat',
        'murakata' => 'bg-[radial-gradient(circle_at_20%_50%,transparent_0_9px,#f39a2b_10px_12px,transparent_13px),radial-gradient(circle_at_50%_50%,transparent_0_9px,#e0301e_10px_12px,transparent_13px),radial-gradient(circle_at_80%_50%,transparent_0_9px,#f39a2b_10px_12px,transparent_13px)]',
        'sungai' => 'rounded bg-[repeating-radial-gradient(circle_at_50%_-60%,transparent_0_14px,#4b7a95_14px_16px)]',
    ];

    $statement = e($content['statement']);
    foreach ($content['highlights'] as $word) {
        $statement = str_replace(e($word), '<span class="text-accent">'.e($word).'</span>', $statement);
    }
@endphp

<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-16 md:py-28 lg:py-32'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s) }}">
        <x-kicker>{{ $content['kicker'] }}</x-kicker>
        {{-- Teks sudah di-escape lewat e() di atas; hanya span sorotan yang ditambahkan. --}}
        <h2 id="{{ $headingId }}" class="block-measure mt-3.5 max-w-[18em] {{ BlockLayout::title($s, 'text-[clamp(2rem,4.6vw,4rem)]') }} leading-[1.08] font-bold tracking-normal normal-case [font-stretch:80%]" data-reveal>{!! $statement !!}</h2>

        <ul class="mt-10 grid gap-4 sm:grid-cols-2 md:mt-18 lg:grid-cols-4">
            @foreach ($content['cards'] as $card)
                <li class="relative flex flex-col overflow-hidden border border-line bg-surface-raised p-6 sm:min-h-75" data-reveal>
                    <span @class(['absolute top-5 right-5 size-14 opacity-90', $icons[$card['icon']] ?? '']) aria-hidden="true"></span>
                    <span class="text-[11px] font-bold tracking-[0.18em] text-flame uppercase">{{ $card['label'] }}</span>
                    <h3 class="font-condensed mt-auto pt-12 text-[clamp(1.625rem,2.4vw,2.125rem)] leading-none font-extrabold uppercase">{{ $card['title'] }}</h3>
                    <p class="mt-3 text-sm text-ink-muted">{{ $card['text'] }}</p>
                </li>
            @endforeach
        </ul>

        <ul class="mt-10 grid border-t border-line md:mt-18 md:grid-cols-3">
            @foreach ($content['points'] as $point)
                <li class="grid gap-1.5 pt-6 pr-6" data-reveal>
                    <strong class="text-[13px] tracking-[0.16em] uppercase">{{ $point['title'] }}</strong>
                    <span class="text-ink-muted">{{ $point['text'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
