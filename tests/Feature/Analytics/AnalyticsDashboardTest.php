<?php

declare(strict_types=1);

use App\Actions\Analytics\GetAnalyticsReport;
use App\Enums\AnalyticsPeriod;
use App\Enums\CampaignStatus;
use App\Enums\DeviceType;
use App\Livewire\Admin\Analytics\Index;
use App\Models\EmailCampaign;
use App\Models\PageView;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Analytics\AnalyticsReport;
use App\Support\Analytics\DateRange;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function wita(string $time): CarbonImmutable
{
    return CarbonImmutable::parse($time, 'Asia/Makassar');
}

function analyticsReport(DateRange $range): AnalyticsReport
{
    return app(GetAnalyticsReport::class)->build($range);
}

beforeEach(function (): void {
    $this->travelTo(wita('2026-12-28 10:00'));
});

it('redirects guests to the admin login', function (): void {
    $this->get(route('admin.analytics'))->assertRedirect(route('admin.login'));
});

it('forbids customers', function (): void {
    $this->actingAs(User::factory()->create())->get(route('admin.analytics'))->assertForbidden();
    Livewire::actingAs(User::factory()->create())->test(Index::class)->assertForbidden();
});

it('shows an empty state and the sales note to admins', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertSee(__('admin.analytics.title'))
        ->assertSee(__('admin.analytics.empty_heading'))
        ->assertSee(__('admin.analytics.sales_text'));
});

it('renders the chart and tables when there is traffic', function (): void {
    $product = catalogProduct(['name' => 'Kaos Borneo']);
    PageView::factory()->visitor('a')->create(['path' => '/produk/'.$product->slug, 'product_id' => $product->id, 'referrer_host' => 'instagram.com']);
    PageView::factory()->visitor('b')->create(['utm_source' => 'newsletter', 'utm_medium' => 'email', 'utm_campaign' => '3-drop']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics'))
        ->assertOk()
        ->assertSee('<svg', false)
        ->assertSee('Kaos Borneo')
        ->assertSee(route('admin.products.edit', $product->id), false)
        ->assertSee('instagram.com')
        ->assertSee(__('admin.analytics.direct'))
        ->assertSee('3-drop')
        ->assertDontSee(__('admin.analytics.empty_heading'));
});

it('counts a view at 23:30 WITA on that WITA day', function (): void {
    PageView::factory()->at(wita('2026-12-27 23:30'))->create();
    PageView::factory()->at(wita('2026-12-28 00:10'))->create();

    expect(PageView::query()->orderBy('id')->pluck('viewed_on')->all())->toBe(['2026-12-27', '2026-12-28']);

    expect(analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Today))->kpi('views')['value'])->toBe(1)
        ->and(analyticsReport(DateRange::custom('2026-12-27', '2026-12-27'))->kpi('views')['value'])->toBe(1)
        ->and(analyticsReport(DateRange::custom('2026-12-27', '2026-12-28'))->kpi('views')['value'])->toBe(2);
});

it('buckets today by WITA hour', function (): void {
    PageView::factory()->at(wita('2026-12-28 00:10'))->create();
    PageView::factory()->at(wita('2026-12-28 09:15'))->count(2)->create();

    $trend = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Today));

    expect($trend->granularity)->toBe('hour')
        ->and($trend->trend)->toHaveCount(24)
        ->and($trend->trend[0]['views'])->toBe(1)
        ->and($trend->trend[9]['views'])->toBe(2);
});

it('sums unique visitors per day and computes pages per visit', function (): void {
    PageView::factory()->visitor('a')->at(wita('2026-12-27 10:00'))->count(3)->create();
    PageView::factory()->visitor('b')->at(wita('2026-12-27 11:00'))->create();
    // Hash yang sama di hari lain = kunjungan baru (hash berganti setiap hari).
    PageView::factory()->visitor('a')->at(wita('2026-12-28 08:00'))->create();

    $report = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Week));

    expect($report->kpi('visitors')['value'])->toBe(3)
        ->and($report->kpi('views')['value'])->toBe(5)
        ->and($report->kpi('pages_per_visit')['value'])->toBe(1.7)
        ->and($report->granularity)->toBe('day')
        ->and($report->trend)->toHaveCount(7)
        ->and($report->trend[5]['visitors'])->toBe(2)
        ->and($report->trend[6]['visitors'])->toBe(1);
});

it('compares with the previous period of the same length', function (): void {
    // 7 hari: 22–28 Des; periode sebelumnya 15–21 Des.
    PageView::factory()->at(wita('2026-12-20 10:00'))->count(2)->create();
    PageView::factory()->at(wita('2026-12-26 10:00'))->count(3)->create();
    PageView::factory()->at(wita('2026-12-14 10:00'))->count(9)->create();

    $kpi = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Week))->kpi('views');

    expect($kpi['value'])->toBe(3)
        ->and($kpi['previous'])->toBe(2)
        ->and($kpi['change'])->toBe(50.0);
});

it('lists top pages, products, sources, campaigns, and devices', function (): void {
    $kaos = catalogProduct(['name' => 'Kaos Borneo']);
    $topi = catalogProduct(['name' => 'Topi Meratus']);

    PageView::factory()->visitor('a')->count(3)->create(['path' => '/produk/kaos', 'product_id' => $kaos->id, 'device' => DeviceType::Mobile]);
    PageView::factory()->visitor('b')->create(['path' => '/produk/kaos', 'product_id' => $kaos->id, 'device' => DeviceType::Mobile, 'referrer_host' => 'instagram.com']);
    PageView::factory()->visitor('c')->create(['path' => '/produk/topi', 'product_id' => $topi->id, 'referrer_host' => 'instagram.com', 'utm_source' => 'newsletter', 'utm_medium' => 'email', 'utm_campaign' => '1-drop']);
    PageView::factory()->visitor('d')->create(['path' => '/', 'device' => DeviceType::Tablet]);

    $report = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Month));

    expect($report->pages[0])->toBe(['path' => '/produk/kaos', 'views' => 4, 'visitors' => 2])
        ->and($report->products)->toBe([
            ['id' => $kaos->id, 'name' => 'Kaos Borneo', 'views' => 4, 'visitors' => 2],
            ['id' => $topi->id, 'name' => 'Topi Meratus', 'views' => 1, 'visitors' => 1],
        ])
        ->and($report->sources[0])->toBe(['host' => null, 'views' => 4, 'visitors' => 2])
        ->and($report->sources[1])->toBe(['host' => 'instagram.com', 'views' => 2, 'visitors' => 2])
        ->and($report->campaigns)->toBe([['source' => 'newsletter', 'medium' => 'email', 'campaign' => '1-drop', 'views' => 1, 'visitors' => 1]])
        ->and($report->devices[0])->toBe(['device' => 'mobile', 'views' => 4, 'visitors' => 2, 'share' => 50.0]);
});

it('counts new accounts, confirmed subscribers, and sent campaigns in the range', function (): void {
    User::factory()->create(['created_at' => wita('2026-12-27 23:30')]);
    User::factory()->create(['created_at' => wita('2026-11-01 10:00')]);
    User::factory()->admin()->create(['created_at' => wita('2026-12-27 10:00')]);

    Subscriber::factory()->create(['confirmed_at' => wita('2026-12-26 10:00')]);
    Subscriber::factory()->pending()->create();

    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sent, 'started_at' => wita('2026-12-27 08:00'), 'sent_count' => 42])->save();
    EmailCampaign::factory()->create();

    $report = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Week));

    expect($report->kpi('new_accounts')['value'])->toBe(1)
        ->and($report->kpi('new_subscribers')['value'])->toBe(1)
        ->and($report->kpi('campaigns_sent')['value'])->toBe(1)
        ->and($report->kpi('campaigns_sent')['extra'])->toBe(42);
});

it('draws long ranges per month', function (): void {
    PageView::factory()->at(wita('2026-06-15 10:00'))->create();

    $report = analyticsReport(DateRange::forPeriod(AnalyticsPeriod::Year));

    expect($report->granularity)->toBe('month')
        ->and($report->trend)->toHaveCount(13)
        ->and(array_sum(array_column($report->trend, 'views')))->toBe(1);
});

it('switches periods and rejects invalid custom ranges', function (): void {
    PageView::factory()->at(wita('2026-10-01 10:00'))->create();
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Index::class)
        ->assertSee(__('admin.analytics.empty_heading'), false)
        ->set('period', '90-hari')
        ->assertDontSee(__('admin.analytics.empty_heading'), false)
        ->set('period', 'pilih-tanggal')
        ->assertSet('from', '2026-11-29')
        ->assertSet('to', '2026-12-28')
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-01')
        ->assertSee(__('admin.analytics.invalid_range', ['days' => DateRange::MAX_DAYS]));
});

it('caches the report for a few minutes', function (): void {
    $range = DateRange::forPeriod(AnalyticsPeriod::Today);
    $action = app(GetAnalyticsReport::class);

    expect($action->handle($range)->kpi('views')['value'])->toBe(0);
    PageView::factory()->create();
    expect($action->handle($range)->kpi('views')['value'])->toBe(0);

    $this->travel(6)->minutes();
    expect($action->handle($range)->kpi('views')['value'])->toBe(1);
});

it('links the admin dashboard to the analytics page', function (): void {
    PageView::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.analytics', ['periode' => '7-hari']), false)
        ->assertSee(__('admin.dashboard.analytics_heading'));
});

it('builds WITA day ranges', function (): void {
    $range = DateRange::forPeriod(AnalyticsPeriod::Month);

    expect($range->startDate())->toBe('2026-11-29')
        ->and($range->endDate())->toBe('2026-12-28')
        ->and($range->days())->toBe(30)
        ->and($range->previous()->startDate())->toBe('2026-10-30')
        ->and($range->previous()->endDate())->toBe('2026-11-28')
        ->and(DateRange::forPeriod(AnalyticsPeriod::Year)->startDate())->toBe('2025-12-29');

    expect(fn () => DateRange::custom('2026-02-30', '2026-03-01'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => DateRange::custom('2024-01-01', '2026-01-01'))->toThrow(InvalidArgumentException::class);
});
