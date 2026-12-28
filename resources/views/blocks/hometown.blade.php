@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];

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

        {{-- Kartu bernomor dengan garis atas, senada dengan gaya katalog; garis berubah warna saat disorot.
             Kolom `icon` di CMS tidak lagi digambar (ilustrasi warna-warni tidak cocok dengan tampilan toko). --}}
        <ol class="mt-12 grid gap-x-8 gap-y-10 sm:grid-cols-2 md:mt-20 lg:grid-cols-4">
            @foreach ($content['cards'] as $card)
                <li class="group relative flex flex-col border-t border-line pt-6" data-reveal style="--reveal-delay: {{ $loop->index * 90 }}ms">
                    <span class="absolute -top-px left-0 h-px w-full origin-left scale-x-0 bg-accent transition-transform duration-500 ease-brand group-hover:scale-x-100" aria-hidden="true"></span>
                    <div class="flex items-baseline justify-between gap-4">
                        <span class="text-[11px] font-bold tracking-[0.18em] text-flame uppercase">{{ $card['label'] }}</span>
                        <span class="font-condensed text-outline text-4xl leading-none font-extrabold opacity-60 transition-opacity duration-500 group-hover:opacity-100" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <h3 class="font-condensed mt-8 text-[clamp(1.75rem,2.6vw,2.375rem)] leading-[0.95] font-extrabold uppercase">{{ $card['title'] }}</h3>
                    <p class="mt-3 max-w-[30em] text-sm leading-relaxed text-ink-muted">{{ $card['text'] }}</p>
                </li>
            @endforeach
        </ol>

        <ul class="mt-14 grid border-t border-line md:mt-20 md:grid-cols-3">
            @foreach ($content['points'] as $point)
                <li class="grid gap-1.5 pt-6 pr-6" data-reveal style="--reveal-delay: {{ $loop->index * 90 }}ms">
                    <strong class="text-[13px] tracking-[0.16em] uppercase">{{ $point['title'] }}</strong>
                    <span class="text-ink-muted">{{ $point['text'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
