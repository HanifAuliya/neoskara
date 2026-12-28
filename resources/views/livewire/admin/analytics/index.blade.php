@php
    $fmt = fn (int|float $n, int $decimals = 0): string => number_format($n, $decimals, ',', '.');
    $rangeText = $range->isSingleDay()
        ? __('admin.analytics.range_single', ['date' => $range->start->translatedFormat('j F Y')])
        : __('admin.analytics.range', ['from' => $range->start->translatedFormat('j M Y'), 'to' => $range->end->translatedFormat('j M Y')]);
@endphp

<div>
    <x-admin.page-header :title="__('admin.analytics.title')">
        <p class="text-sm text-ink-muted">{{ $rangeText }}</p>
    </x-admin.page-header>

    {{-- Filter rentang: satu baris di atas semua angka. --}}
    <div class="mb-6 flex flex-wrap items-end gap-4">
        <fieldset>
            <legend class="sr-only">{{ __('admin.analytics.period_label') }}</legend>
            <div class="flex flex-wrap border border-line">
                @foreach ($periods as $option)
                    <label wire:key="period-{{ $option->value }}" @class([
                        'cursor-pointer px-3 py-2 text-xs font-bold tracking-[0.12em] uppercase transition-colors focus-within:outline-2 focus-within:outline-accent',
                        'bg-ink text-surface' => $activePeriod === $option,
                        'text-ink-muted hover:bg-ink/5 hover:text-ink' => $activePeriod !== $option,
                    ])>
                        <input type="radio" class="sr-only" wire:model.live="period" value="{{ $option->value }}">
                        {{ $option->label() }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        @if ($activePeriod === \App\Enums\AnalyticsPeriod::Custom)
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="analytics-from" class="form-label">{{ __('admin.analytics.from') }}</label>
                    <input id="analytics-from" type="date" wire:model.live.blur="from" max="{{ now()->toDateString() }}" class="form-input">
                </div>
                <div>
                    <label for="analytics-to" class="form-label">{{ __('admin.analytics.to') }}</label>
                    <input id="analytics-to" type="date" wire:model.live.blur="to" max="{{ now()->toDateString() }}" class="form-input">
                </div>
            </div>
        @endif
    </div>

    @if ($invalidRange)
        <p role="alert" class="mb-6 border border-accent/50 bg-ember/60 px-4 py-3 text-sm">{{ __('admin.analytics.invalid_range', ['days' => \App\Support\Analytics\DateRange::MAX_DAYS]) }}</p>
    @endif

    <div wire:loading.class="opacity-60" class="transition-opacity">
        <p class="mb-3 text-xs text-ink-subtle">{{ __('admin.analytics.compared', ['from' => $previous->start->translatedFormat('j M Y'), 'to' => $previous->end->translatedFormat('j M Y')]) }}</p>

        <dl class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($report->kpis as $kpi)
                @php
                    $isRatio = $kpi['key'] === 'pages_per_visit';
                    $change = $kpi['change'];
                @endphp
                <div class="admin-card" wire:key="kpi-{{ $kpi['key'] }}">
                    <dt class="text-[11px] font-bold tracking-[0.14em] text-ink-muted uppercase">{{ __('admin.analytics.kpis.'.$kpi['key']) }}</dt>
                    <dd class="mt-2 text-3xl font-extrabold font-condensed tabular-nums">{{ $fmt($kpi['value'], $isRatio ? 1 : 0) }}</dd>
                    @if ($kpi['extra'] !== null)
                        <dd class="mt-1 text-xs text-ink-muted">{{ __('admin.analytics.emails_sent', ['count' => $fmt($kpi['extra'])]) }}</dd>
                    @endif
                    <dd class="mt-2 text-xs text-ink-muted">
                        @if ($change === null)
                            <span>{{ $kpi['value'] > 0 ? __('admin.analytics.change_new') : '—' }}</span>
                        @elseif ($change > 0)
                            <span aria-hidden="true" class="font-bold text-ink">▲ {{ $fmt($change, 1) }}%</span>
                            <span class="sr-only">{{ __('admin.analytics.change_up', ['value' => $fmt($change, 1)]) }}</span>
                        @elseif ($change < 0)
                            <span aria-hidden="true" class="font-bold text-ink">▼ {{ $fmt(abs($change), 1) }}%</span>
                            <span class="sr-only">{{ __('admin.analytics.change_down', ['value' => $fmt(abs($change), 1)]) }}</span>
                        @else
                            <span>{{ __('admin.analytics.change_flat') }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        @if (! $report->hasTraffic())
            <section class="admin-card mt-8 text-center" aria-labelledby="analytics-empty">
                <h2 id="analytics-empty" class="admin-heading">{{ __('admin.analytics.empty_heading') }}</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-ink-muted">{{ __('admin.analytics.empty_text') }}</p>
                @if (app()->isLocal())
                    <p class="mt-3 text-sm text-ink-muted">{{ __('admin.analytics.empty_demo') }} <code class="font-mono text-xs text-ink">php artisan neoskara:demo-analytics</code></p>
                @endif
            </section>
        @else
            <section class="admin-card mt-8" aria-labelledby="analytics-trend">
                <h2 id="analytics-trend" class="admin-heading mb-4">{{ __('admin.analytics.trend') }} <span class="font-normal text-ink-muted normal-case tracking-normal">· {{ __('admin.analytics.trend_'.$report->granularity) }}</span></h2>
                <x-admin.trend-chart :points="$report->trend" :granularity="$report->granularity" />
            </section>

            <div class="mt-8 grid gap-6 xl:grid-cols-2">
                {{-- Halaman teratas --}}
                <section class="admin-card" aria-labelledby="analytics-pages">
                    <h2 id="analytics-pages" class="admin-heading mb-4">{{ __('admin.analytics.pages') }}</h2>
                    <table class="w-full text-left text-sm">
                        <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                            <tr class="border-b border-line">
                                <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.path') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.visitors') }}</th>
                                <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.views') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->pages as $row)
                                <tr class="border-b border-line/60 last:border-0">
                                    <td class="max-w-0 truncate py-2 pr-4 font-mono text-xs" title="{{ $row['path'] }}">{{ $row['path'] }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $fmt($row['visitors']) }}</td>
                                    <td class="py-2 text-right tabular-nums">{{ $fmt($row['views']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>

                {{-- Produk paling dilihat --}}
                <section class="admin-card" aria-labelledby="analytics-products">
                    <h2 id="analytics-products" class="admin-heading mb-4">{{ __('admin.analytics.products') }}</h2>
                    @if ($report->products === [])
                        <p class="text-sm text-ink-muted">{{ __('admin.analytics.table_empty') }}</p>
                    @else
                        <table class="w-full text-left text-sm">
                            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                                <tr class="border-b border-line">
                                    <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.product') }}</th>
                                    <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.visitors') }}</th>
                                    <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.views') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->products as $row)
                                    <tr class="border-b border-line/60 last:border-0">
                                        <td class="max-w-0 truncate py-2 pr-4"><a href="{{ route('admin.products.edit', $row['id']) }}" class="font-semibold hover:text-flame">{{ $row['name'] }}</a></td>
                                        <td class="py-2 pr-4 text-right tabular-nums">{{ $fmt($row['visitors']) }}</td>
                                        <td class="py-2 text-right tabular-nums">{{ $fmt($row['views']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>

                {{-- Tambah ke keranjang per produk (tabel cart_additions) --}}
                <section class="admin-card" aria-labelledby="analytics-cart-adds">
                    <h2 id="analytics-cart-adds" class="admin-heading mb-4">{{ __('admin.analytics.cart_adds') }}</h2>
                    @if ($report->cartAdds === [])
                        <p class="text-sm text-ink-muted">{{ __('admin.analytics.table_empty') }}</p>
                    @else
                        <table class="w-full text-left text-sm">
                            <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                                <tr class="border-b border-line">
                                    <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.product') }}</th>
                                    <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.cart_adds_count') }}</th>
                                    <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.cart_adds_quantity') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->cartAdds as $row)
                                    <tr class="border-b border-line/60 last:border-0">
                                        <td class="max-w-0 truncate py-2 pr-4"><a href="{{ route('admin.products.edit', $row['id']) }}" class="font-semibold hover:text-flame">{{ $row['name'] }}</a></td>
                                        <td class="py-2 pr-4 text-right tabular-nums">{{ $fmt($row['adds']) }}</td>
                                        <td class="py-2 text-right tabular-nums">{{ $fmt($row['quantity']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <p class="form-help">{{ __('admin.analytics.cart_adds_note') }}</p>
                </section>

                {{-- Sumber kunjungan --}}
                <section class="admin-card" aria-labelledby="analytics-sources">
                    <h2 id="analytics-sources" class="admin-heading mb-4">{{ __('admin.analytics.sources') }}</h2>
                    <table class="w-full text-left text-sm">
                        <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                            <tr class="border-b border-line">
                                <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.source') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.visitors') }}</th>
                                <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.views') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->sources as $row)
                                <tr class="border-b border-line/60 last:border-0">
                                    <td @class(['max-w-0 truncate py-2 pr-4', 'text-ink-muted' => $row['host'] === null])>{{ $row['host'] ?? __('admin.analytics.direct') }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $fmt($row['visitors']) }}</td>
                                    <td class="py-2 text-right tabular-nums">{{ $fmt($row['views']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>

                {{-- Perangkat --}}
                <section class="admin-card" aria-labelledby="analytics-devices">
                    <h2 id="analytics-devices" class="admin-heading mb-4">{{ __('admin.analytics.device') }}</h2>
                    <ul class="space-y-4">
                        @foreach ($report->devices as $row)
                            @php($type = \App\Enums\DeviceType::tryFrom($row['device']))
                            <li>
                                <div class="mb-1.5 flex items-baseline justify-between gap-4 text-sm">
                                    <span class="font-semibold">{{ $type?->label() ?? $row['device'] }}</span>
                                    <span class="tabular-nums text-ink-muted"><span class="font-bold text-ink">{{ $fmt($row['share'], 1) }}%</span> · {{ $fmt($row['visitors']) }} {{ strtolower(__('admin.analytics.visitors')) }}</span>
                                </div>
                                <div class="h-2 bg-ink/10" aria-hidden="true">
                                    <div class="h-2 rounded-r-sm" style="width: {{ $row['share'] }}%; background-color: {{ \App\View\Components\Admin\TrendChart::VIEWS_COLOR }}"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Kampanye / UTM --}}
                <section class="admin-card xl:col-span-2" aria-labelledby="analytics-campaigns">
                    <h2 id="analytics-campaigns" class="admin-heading mb-4">{{ __('admin.analytics.campaigns') }}</h2>
                    @if ($report->campaigns === [])
                        <p class="text-sm text-ink-muted">{{ __('admin.analytics.campaigns_empty') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[32rem] text-left text-sm">
                                <thead class="text-[11px] tracking-[0.14em] text-ink-muted uppercase">
                                    <tr class="border-b border-line">
                                        <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.utm_source') }}</th>
                                        <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.utm_medium') }}</th>
                                        <th scope="col" class="py-2 pr-4 font-semibold">{{ __('admin.analytics.utm_campaign') }}</th>
                                        <th scope="col" class="py-2 pr-4 text-right font-semibold">{{ __('admin.analytics.visitors') }}</th>
                                        <th scope="col" class="py-2 text-right font-semibold">{{ __('admin.analytics.views') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($report->campaigns as $row)
                                        <tr class="border-b border-line/60 last:border-0">
                                            <td class="py-2 pr-4">{{ $row['source'] ?? '—' }}</td>
                                            <td class="py-2 pr-4">{{ $row['medium'] ?? '—' }}</td>
                                            <td class="py-2 pr-4 font-mono text-xs">{{ $row['campaign'] ?? '—' }}</td>
                                            <td class="py-2 pr-4 text-right tabular-nums">{{ $fmt($row['visitors']) }}</td>
                                            <td class="py-2 text-right tabular-nums">{{ $fmt($row['views']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif

        <section class="admin-card mt-8 border-dashed" aria-labelledby="analytics-sales">
            <h2 id="analytics-sales" class="admin-heading">{{ __('admin.analytics.sales_heading') }}</h2>
            <p class="mt-2 text-sm text-ink-muted">{{ __('admin.analytics.sales_text') }}</p>
        </section>

        <p class="mt-6 text-xs text-ink-subtle">{{ __('admin.analytics.privacy_note', ['days' => config('analytics.retention_days')]) }}</p>
    </div>
</div>
