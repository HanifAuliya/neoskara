<?php

declare(strict_types=1);

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\PageView;
use App\Models\Subscriber;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;

it('prunes page views older than the retention period', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 10:00', 'Asia/Makassar'));
    config(['analytics.retention_days' => 395]);

    $old = PageView::factory()->at(now()->subDays(396))->create();
    $kept = PageView::factory()->at(now()->subDays(395))->create();
    $recent = PageView::factory()->create();

    $this->artisan('neoskara:prune-page-views')->assertSuccessful();

    expect(PageView::query()->pluck('id')->all())->toBe([$kept->id, $recent->id])
        ->and(PageView::query()->find($old->id))->toBeNull();
});

it('schedules the prune command daily', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'neoskara:prune-page-views'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('15 3 * * *');
});

it('generates demo page views locally', function (): void {
    $this->artisan('neoskara:demo-analytics', ['--days' => 2])->assertSuccessful();

    expect(PageView::query()->count())->toBeGreaterThan(0);
});

it('refuses to generate demo data in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('neoskara:demo-analytics', ['--days' => 2])->assertFailed();

    expect(PageView::query()->count())->toBe(0);
});

it('adds UTM parameters to own-site campaign links only', function (): void {
    $product = catalogProduct(['slug' => 'kaos-borneo']);
    $campaign = EmailCampaign::factory()->create(['name' => 'Drop Akhir Tahun', 'product_ids' => [$product->id], 'button_url' => '/shop?kategori=kaos#baru']);
    $subscriber = Subscriber::factory()->create();

    $data = CampaignMail::viewData($campaign, $subscriber);
    $utm = 'utm_source=newsletter&utm_medium=email&utm_campaign='.$campaign->id.'-drop-akhir-tahun';

    expect($data['products'][0]['url'])->toBe(route('products.show', $product).'?'.$utm)
        ->and($data['buttonUrl'])->toBe(url('/shop').'?kategori=kaos&'.$utm.'#baru')
        ->and($data['homeUrl'])->toBe(url('/').'?'.$utm)
        ->and($data['unsubscribeUrl'])->toBe($subscriber->unsubscribeUrl())
        ->and($data['unsubscribeUrl'])->not->toContain('utm_');

    $html = (new CampaignMail($campaign, $subscriber))->render();
    expect($html)->toContain('utm_campaign='.$campaign->id.'-drop-akhir-tahun');

    $campaign->update(['button_url' => 'https://instagram.com/neoskara']);
    expect(CampaignMail::viewData($campaign, $subscriber)['buttonUrl'])->toBe('https://instagram.com/neoskara');
});
