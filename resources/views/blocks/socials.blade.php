@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $items = array_values(array_filter($content['items'], fn (array $item): bool => filled($item['href'])));
    // Nomor lokal 08… diubah ke format internasional 628… untuk tautan wa.me.
    $phone = preg_replace('/\D+/', '', (string) $content['whatsapp']) ?? '';
    $phone = str_starts_with($phone, '0') ? '62'.substr($phone, 1) : $phone;
    $waHref = strlen($phone) >= 9
        ? 'https://wa.me/'.$phone.(filled($content['whatsapp_message']) ? '?text='.rawurlencode($content['whatsapp_message']) : '')
        : null;
@endphp

@if ($items !== [] || filled($content['title']))
    <section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-12 md:py-16'), 'aria-labelledby' => filled($content['title']) ? $headingId : null]) }}>
        <div class="{{ BlockLayout::inner($s, 'text-center') }}">
            @if (filled($content['title']))
                <h2 id="{{ $headingId }}" class="{{ BlockLayout::title($s, 'text-[clamp(1.75rem,3vw,2.5rem)]') }}">{{ $content['title'] }}</h2>
            @endif
            @if ($items !== [])
                <ul class="mt-6 flex flex-wrap justify-center gap-2.5">
                    @foreach ($items as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                target="_blank"
                                rel="noopener"
                                class="grid size-12 place-items-center rounded-full border border-line transition duration-300 ease-brand hover:-translate-y-0.5 hover:border-ink hover:bg-ink hover:text-surface"
                                aria-label="{{ __('admin.blocks.choices.platform.'.$item['platform']) }}"
                                title="{{ __('admin.blocks.choices.platform.'.$item['platform']) }}"
                            >
                                @include('blocks.partials.social-icon', ['platform' => $item['platform'], 'class' => 'size-5.5'])
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif

@if ($waHref !== null && ! $editing)
    <a
        href="{{ $waHref }}"
        target="_blank"
        rel="noopener"
        class="fixed right-4 bottom-4 z-30 grid size-14 place-items-center rounded-full bg-[#25d366] text-white shadow-lg shadow-black/25 transition duration-300 ease-brand hover:scale-105 sm:right-6 sm:bottom-6"
        aria-label="{{ __('store.footer.whatsapp') }}"
        title="{{ __('store.footer.whatsapp') }}"
        data-whatsapp
    >
        @include('blocks.partials.social-icon', ['platform' => 'whatsapp', 'class' => 'size-7'])
    </a>
@endif
