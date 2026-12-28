<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Enums\CampaignStatus;
use App\Models\CartAddition;
use App\Models\EmailCampaign;
use App\Models\PageView;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Analytics\AnalyticsReport;
use App\Support\Analytics\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun dasbor analisis untuk satu rentang tanggal WITA. Semua agregasi memakai kolom
 * `viewed_on` (tanggal WITA, berindeks), jadi tidak ada fungsi tanggal di WHERE.
 *
 * Pengunjung unik = jumlah visitor_hash berbeda per hari, dijumlahkan. Hash berganti setiap hari,
 * jadi orang yang sama di dua hari dihitung dua kali, sama seperti Plausible.
 *
 * @phpstan-import-type Kpi from AnalyticsReport
 * @phpstan-import-type TrendPoint from AnalyticsReport
 * @phpstan-import-type ReportArray from AnalyticsReport
 */
final class GetAnalyticsReport
{
    public const int TOP_LIMIT = 10;

    /** Rentang lebih panjang dari ini digambar per bulan, supaya grafik tetap terbaca. */
    public const int DAILY_LIMIT = 92;

    public function handle(DateRange $range): AnalyticsReport
    {
        $seconds = (int) config('analytics.cache_seconds');

        /** @var ReportArray $data */
        $data = $seconds > 0
            ? Cache::remember('analytics:report:'.$range->key(), $seconds, fn (): array => $this->build($range)->toArray())
            : $this->build($range)->toArray();

        return AnalyticsReport::fromArray($data);
    }

    public function build(DateRange $range): AnalyticsReport
    {
        $daily = $this->dailyTotals($range);
        $previousDaily = $this->dailyTotals($range->previous());

        $granularity = $range->isSingleDay() ? 'hour' : ($range->days() > self::DAILY_LIMIT ? 'month' : 'day');

        return new AnalyticsReport(
            granularity: $granularity,
            kpis: $this->kpis($range, $daily, $previousDaily),
            trend: match ($granularity) {
                'hour' => $this->hourlyTrend($range),
                'month' => $this->monthlyTrend($range, $daily),
                default => $this->dailyTrend($range, $daily),
            },
            pages: $this->topPages($range),
            products: $this->topProducts($range),
            cartAdds: $this->topCartAdds($range),
            sources: $this->sources($range),
            campaigns: $this->campaigns($range),
            devices: $this->devices($range),
        );
    }

    /** @return Builder<PageView> */
    private function views(DateRange $range): Builder
    {
        return PageView::query()->whereBetween('page_views.viewed_on', [$range->startDate(), $range->endDate()]);
    }

    /**
     * @return array<string, array{views: int, visitors: int}>
     */
    private function dailyTotals(DateRange $range): array
    {
        $rows = $this->views($range)
            ->toBase()
            ->selectRaw('viewed_on, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('viewed_on')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[substr((string) $row->viewed_on, 0, 10)] = ['views' => (int) $row->views, 'visitors' => (int) $row->visitors];
        }

        return $totals;
    }

    /**
     * @param  array<string, array{views: int, visitors: int}>  $daily
     * @param  array<string, array{views: int, visitors: int}>  $previousDaily
     * @return list<Kpi>
     */
    private function kpis(DateRange $range, array $daily, array $previousDaily): array
    {
        $previous = $range->previous();

        $visitors = array_sum(array_column($daily, 'visitors'));
        $views = array_sum(array_column($daily, 'views'));
        $previousVisitors = array_sum(array_column($previousDaily, 'visitors'));
        $previousViews = array_sum(array_column($previousDaily, 'views'));

        [$campaigns, $emails] = $this->campaignsSent($range);
        [$previousCampaigns] = $this->campaignsSent($previous);

        return [
            self::kpi('visitors', $visitors, $previousVisitors),
            self::kpi('views', $views, $previousViews),
            self::kpi('pages_per_visit', self::ratio($views, $visitors), self::ratio($previousViews, $previousVisitors)),
            self::kpi('new_accounts', $this->newAccounts($range), $this->newAccounts($previous)),
            self::kpi('new_subscribers', $this->newSubscribers($range), $this->newSubscribers($previous)),
            self::kpi('campaigns_sent', $campaigns, $previousCampaigns, $emails),
        ];
    }

    /** @return Kpi */
    private static function kpi(string $key, int|float $value, int|float $previous, ?int $extra = null): array
    {
        $change = $previous > 0 ? round(($value - $previous) / $previous * 100, 1) : null;

        return ['key' => $key, 'value' => $value, 'previous' => $previous, 'change' => $change, 'extra' => $extra];
    }

    private static function ratio(int $views, int $visitors): float
    {
        return $visitors > 0 ? round($views / $visitors, 1) : 0.0;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private static function bounds(DateRange $range): array
    {
        return [$range->start->startOfDay(), $range->end->endOfDay()];
    }

    private function newAccounts(DateRange $range): int
    {
        return User::query()->customers()->whereBetween('created_at', self::bounds($range))->count();
    }

    /** Alamat yang menyelesaikan double opt-in (atau terverifikasi lewat akun) di rentang ini. */
    private function newSubscribers(DateRange $range): int
    {
        return Subscriber::query()->whereBetween('confirmed_at', self::bounds($range))->count();
    }

    /** @return array{0: int, 1: int} jumlah kampanye yang mulai dikirim, dan email terkirimnya */
    private function campaignsSent(DateRange $range): array
    {
        $row = EmailCampaign::query()
            ->whereIn('status', [CampaignStatus::Sending->value, CampaignStatus::Sent->value])
            ->whereBetween('started_at', self::bounds($range))
            ->toBase()
            ->selectRaw('COUNT(*) as campaigns, COALESCE(SUM(sent_count), 0) as emails')
            ->first();

        return [(int) ($row->campaigns ?? 0), (int) ($row->emails ?? 0)];
    }

    /** @return list<TrendPoint> */
    private function hourlyTrend(DateRange $range): array
    {
        $hour = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';

        $rows = $this->views($range)
            ->toBase()
            ->selectRaw("{$hour} as bucket, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors")
            ->groupByRaw($hour)
            ->get()
            ->keyBy(fn (object $row): int => (int) $row->bucket);

        $points = [];
        for ($h = 0; $h < 24; $h++) {
            $row = $rows->get($h);
            $points[] = [
                'label' => sprintf('%02d', $h),
                'title' => sprintf('%02d.00–%02d.59', $h, $h),
                'visitors' => (int) ($row->visitors ?? 0),
                'views' => (int) ($row->views ?? 0),
            ];
        }

        return $points;
    }

    /**
     * @param  array<string, array{views: int, visitors: int}>  $daily
     * @return list<TrendPoint>
     */
    private function dailyTrend(DateRange $range, array $daily): array
    {
        $points = [];
        for ($day = $range->start; $day->lessThanOrEqualTo($range->end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $points[] = [
                'label' => $day->translatedFormat('j M'),
                'title' => $day->translatedFormat('l, j F Y'),
                'visitors' => $daily[$key]['visitors'] ?? 0,
                'views' => $daily[$key]['views'] ?? 0,
            ];
        }

        return $points;
    }

    /**
     * @param  array<string, array{views: int, visitors: int}>  $daily
     * @return list<TrendPoint>
     */
    private function monthlyTrend(DateRange $range, array $daily): array
    {
        $months = [];
        for ($month = $range->start->startOfMonth(); $month->lessThanOrEqualTo($range->end); $month = $month->addMonthNoOverflow()) {
            $months[$month->format('Y-m')] = [
                'label' => $month->translatedFormat('M y'),
                'title' => $month->translatedFormat('F Y'),
                'visitors' => 0,
                'views' => 0,
            ];
        }

        foreach ($daily as $date => $totals) {
            $key = substr($date, 0, 7);
            if (isset($months[$key])) {
                $months[$key]['visitors'] += $totals['visitors'];
                $months[$key]['views'] += $totals['views'];
            }
        }

        return array_values($months);
    }

    /** @return list<array{path: string, views: int, visitors: int}> */
    private function topPages(DateRange $range): array
    {
        return $this->views($range)
            ->toBase()
            ->selectRaw('path, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('path')
            ->orderByDesc('views')
            ->orderBy('path')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (object $row): array => ['path' => (string) $row->path, 'views' => (int) $row->views, 'visitors' => (int) $row->visitors])
            ->values()
            ->all();
    }

    /** @return list<array{id: int, name: string, views: int, visitors: int}> */
    private function topProducts(DateRange $range): array
    {
        // Join langsung (tanpa scope soft delete): produk yang sudah dihapus tetap tampil dengan namanya.
        return $this->views($range)
            ->toBase()
            ->join('products', 'products.id', '=', 'page_views.product_id')
            ->selectRaw('products.id as id, products.name as name, COUNT(*) as views, COUNT(DISTINCT page_views.visitor_hash) as visitors')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('views')
            ->orderBy('products.name')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name, 'views' => (int) $row->views, 'visitors' => (int) $row->visitors])
            ->values()
            ->all();
    }

    /** @return list<array{id: int, name: string, adds: int, quantity: int}> */
    private function topCartAdds(DateRange $range): array
    {
        return CartAddition::query()
            ->toBase()
            ->whereBetween('cart_additions.added_on', [$range->startDate(), $range->endDate()])
            ->join('products', 'products.id', '=', 'cart_additions.product_id')
            ->selectRaw('products.id as id, products.name as name, COUNT(*) as adds, SUM(cart_additions.quantity) as quantity')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('adds')
            ->orderBy('products.name')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name, 'adds' => (int) $row->adds, 'quantity' => (int) $row->quantity])
            ->values()
            ->all();
    }

    /** @return list<array{host: string|null, views: int, visitors: int}> */
    private function sources(DateRange $range): array
    {
        return $this->views($range)
            ->toBase()
            ->selectRaw('referrer_host, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('referrer_host')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (object $row): array => [
                'host' => $row->referrer_host === null ? null : (string) $row->referrer_host,
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
            ])
            ->values()
            ->all();
    }

    /** @return list<array{source: string|null, medium: string|null, campaign: string|null, views: int, visitors: int}> */
    private function campaigns(DateRange $range): array
    {
        $nullable = fn (mixed $value): ?string => $value === null ? null : (string) $value;

        return $this->views($range)
            ->where(fn (Builder $query) => $query->whereNotNull('utm_source')->orWhereNotNull('utm_medium')->orWhereNotNull('utm_campaign'))
            ->toBase()
            ->selectRaw('utm_source, utm_medium, utm_campaign, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('utm_source', 'utm_medium', 'utm_campaign')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (object $row): array => [
                'source' => $nullable($row->utm_source),
                'medium' => $nullable($row->utm_medium),
                'campaign' => $nullable($row->utm_campaign),
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
            ])
            ->values()
            ->all();
    }

    /**
     * Porsi perangkat dihitung dari pengunjung unik, bukan tampilan halaman.
     *
     * @return list<array{device: string, views: int, visitors: int, share: float}>
     */
    private function devices(DateRange $range): array
    {
        $rows = $this->views($range)
            ->toBase()
            ->selectRaw('device, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('device')
            ->orderByDesc('visitors')
            ->get();

        $total = (int) $rows->sum(fn (object $row): int => (int) $row->visitors);

        return $rows
            ->map(fn (object $row): array => [
                'device' => (string) $row->device,
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
                'share' => $total > 0 ? round((int) $row->visitors / $total * 100, 1) : 0.0,
            ])
            ->values()
            ->all();
    }
}
