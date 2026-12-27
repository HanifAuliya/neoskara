@php
    $columns = $bars();
    $titleId = 'trend-title-'.$granularity;
    $descId = 'trend-desc-'.$granularity;
    $fmt = fn (int $n): string => number_format($n, 0, ',', '.');
@endphp

<div>
    {{-- Legenda di atas grafik; bentuk penanda sama dengan bentuk di grafik, jadi tidak bergantung warna saja. --}}
    <ul class="mb-3 flex flex-wrap gap-5 text-xs text-ink-muted">
        <li class="flex items-center gap-2">
            <span class="inline-block size-3 rounded-sm" style="background-color: {{ \App\View\Components\Admin\TrendChart::VIEWS_COLOR }}" aria-hidden="true"></span>
            {{ __('admin.analytics.kpis.views') }}
        </li>
        <li class="flex items-center gap-2">
            <svg viewBox="0 0 18 10" class="h-2.5 w-[18px]" aria-hidden="true"><path d="M1 5h16" stroke="{{ \App\View\Components\Admin\TrendChart::VISITORS_COLOR }}" stroke-width="2" /><circle cx="9" cy="5" r="3.5" fill="{{ \App\View\Components\Admin\TrendChart::VISITORS_COLOR }}" /></svg>
            {{ __('admin.analytics.kpis.visitors') }}
        </li>
    </ul>

    <div class="overflow-x-auto">
        <svg
            viewBox="0 0 {{ \App\View\Components\Admin\TrendChart::WIDTH }} {{ \App\View\Components\Admin\TrendChart::HEIGHT }}"
            class="h-auto w-full min-w-[36rem]"
            role="img"
            aria-labelledby="{{ $titleId }} {{ $descId }}"
        >
            <title id="{{ $titleId }}">{{ __('admin.analytics.chart_title', ['granularity' => __('admin.analytics.trend_'.$granularity)]) }}</title>
            <desc id="{{ $descId }}">{{ __('admin.analytics.chart_desc', ['max' => $fmt($max()), 'label' => $peakLabel()]) }}</desc>

            {{-- Garis bantu tipis dan label sumbu Y. --}}
            @foreach ($gridLines() as $grid)
                <line x1="{{ $padLeft() }}" x2="{{ $plotRight() }}" y1="{{ $grid['y'] }}" y2="{{ $grid['y'] }}" stroke="currentColor" class="text-ink/10" stroke-width="1" />
                <text x="{{ $padLeft() - 8 }}" y="{{ $grid['y'] + 4 }}" text-anchor="end" class="fill-ink-muted" font-size="11">{{ $grid['label'] }}</text>
            @endforeach

            @foreach ($columns as $bar)
                @if ($bar['bar'])
                    <path d="{{ $bar['bar'] }}" fill="{{ \App\View\Components\Admin\TrendChart::VIEWS_COLOR }}" />
                @endif
                @if ($bar['label'])
                    <text x="{{ $bar['cx'] }}" y="{{ $labelY() }}" text-anchor="middle" class="fill-ink-muted" font-size="11">{{ $bar['label'] }}</text>
                @endif
            @endforeach

            <polyline points="{{ $line() }}" fill="none" stroke="{{ \App\View\Components\Admin\TrendChart::VISITORS_COLOR }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />

            @if ($showMarkers())
                @foreach ($columns as $bar)
                    <circle cx="{{ $bar['cx'] }}" cy="{{ $bar['cy'] }}" r="4" fill="{{ \App\View\Components\Admin\TrendChart::VISITORS_COLOR }}" stroke="#141416" stroke-width="2" />
                @endforeach
            @endif

            {{-- Area sentuh selebar satu kolom penuh, dengan tooltip bawaan browser. --}}
            @foreach ($columns as $bar)
                <rect x="{{ $bar['x'] }}" y="{{ $plotTop() }}" width="{{ $bar['slot'] }}" height="{{ $plotHeight() }}" class="fill-transparent hover:fill-ink/5">
                    <title>{{ $bar['title'] }}: {{ $fmt($bar['visitors']) }} {{ strtolower(__('admin.analytics.visitors')) }}, {{ $fmt($bar['views']) }} {{ strtolower(__('admin.analytics.views')) }}</title>
                </rect>
            @endforeach
        </svg>
    </div>

    <details class="mt-4 text-sm">
        <summary class="cursor-pointer text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-ink">{{ __('admin.analytics.show_table') }}</summary>
        <div class="mt-3 max-h-80 overflow-y-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                    <tr class="border-b border-line">
                        <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.col_time') }}</th>
                        <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.visitors') }}</th>
                        <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.views') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($columns as $bar)
                        <tr class="border-b border-line/60">
                            <th scope="row" class="py-1.5 pr-4 font-normal">{{ $bar['title'] }}</th>
                            <td class="py-1.5 pr-4 text-right tabular-nums">{{ $fmt($bar['visitors']) }}</td>
                            <td class="py-1.5 text-right tabular-nums">{{ $fmt($bar['views']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
