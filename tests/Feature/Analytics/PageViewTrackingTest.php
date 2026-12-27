<?php

declare(strict_types=1);

use App\Enums\DeviceType;
use App\Models\PageView;
use App\Models\User;
use App\Support\Analytics\VisitorHash;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

beforeEach(function (): void {
    $this->withHeader('User-Agent', BROWSER_UA);
});

it('records a storefront page view without storing the IP', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get('/')->assertOk();

    $view = PageView::query()->sole();
    expect($view->path)->toBe('/')
        ->and($view->route_name)->toBe('home')
        ->and($view->device)->toBe(DeviceType::Desktop)
        ->and($view->visitor_hash)->toHaveLength(64)
        ->and($view->viewed_on)->toBe(now()->toDateString());

    // Tidak ada kolom yang memuat IP mentah.
    expect(json_encode(PageView::query()->toBase()->first()))->not->toContain('203.0.113.7');
});

it('detects mobile and tablet devices', function (string $userAgent, DeviceType $device): void {
    $this->withHeader('User-Agent', $userAgent)->get('/')->assertOk();

    expect(PageView::query()->sole()->device)->toBe($device);
})->with([
    'iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1', DeviceType::Mobile],
    'Android HP' => ['Mozilla/5.0 (Linux; Android 15; Pixel 9) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36', DeviceType::Mobile],
    'iPad' => ['Mozilla/5.0 (iPad; CPU OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1', DeviceType::Tablet],
    'Android tablet' => ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 Chrome/131.0 Safari/537.36', DeviceType::Tablet],
]);

it('does not record admins', function (): void {
    $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('records logged-in customers with their user id', function (): void {
    $customer = User::factory()->create();

    $this->actingAs($customer)->get('/')->assertOk();

    expect(PageView::query()->sole()->user_id)->toBe($customer->id);
});

it('does not record bots and link previews', function (string $userAgent): void {
    $this->withHeader('User-Agent', $userAgent)->get('/')->assertOk();

    expect(PageView::query()->count())->toBe(0);
})->with([
    'Googlebot' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'Bingbot' => 'Mozilla/5.0 (compatible; bingbot/2.0)',
    'Yahoo Slurp' => 'Mozilla/5.0 (compatible; Yahoo! Slurp)',
    'Headless Chrome' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 HeadlessChrome/131.0 Safari/537.36',
    'Lighthouse' => 'Mozilla/5.0 (Linux; Android 11) Chrome-Lighthouse',
    'WhatsApp' => 'WhatsApp/2.23.20.0',
    'Facebook preview' => 'facebookexternalhit/1.1',
    'curl' => 'curl/8.5.0',
    'kosong' => '',
]);

it('honors Do Not Track and Global Privacy Control', function (string $header): void {
    $this->withHeader($header, '1')->get('/')->assertOk();

    expect(PageView::query()->count())->toBe(0);
})->with(['DNT', 'Sec-GPC']);

it('does not record prefetch requests', function (string $header, string $value): void {
    $this->withHeader($header, $value)->get('/')->assertOk();

    expect(PageView::query()->count())->toBe(0);
})->with([
    ['Sec-Purpose', 'prefetch'],
    ['Sec-Purpose', 'prefetch;prerender'],
    ['Purpose', 'prefetch'],
]);

it('does not record non-GET requests', function (): void {
    Route::middleware('web')->post('/_uji/post', fn () => response('<!DOCTYPE html><p>ok</p>'));

    $this->withoutMiddleware(PreventRequestForgery::class)
        ->post('/_uji/post')
        ->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record non-HTML responses', function (): void {
    Route::middleware('web')->get('/_uji/json', fn () => response()->json(['ok' => true]));

    $this->get('/_uji/json')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record missing pages', function (): void {
    $this->get('/produk/tidak-ada')->assertNotFound();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record Livewire requests or the CMS', function (): void {
    $this->withHeader('X-Livewire', '1')->get('/')->assertOk();
    $this->get('/admin/login')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record theme preview requests', function (): void {
    $this->get('/?pratinjau=1')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record pages whose address holds a secret token', function (): void {
    $this->get(route('password.reset', ['token' => str_repeat('a', 40)]))->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('does not record anything when analytics is disabled', function (): void {
    config(['analytics.enabled' => false]);

    $this->get('/')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('never breaks the page when recording fails', function (): void {
    Schema::drop('page_views');

    $this->get('/')->assertOk();
});

it('keeps the same visitor hash within a day and rotates it the next day', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 09:00', 'Asia/Makassar'));
    $this->get('/')->assertOk();
    $this->get('/shop')->assertOk();

    $this->travelTo(CarbonImmutable::parse('2026-12-29 09:00', 'Asia/Makassar'));
    $this->get('/')->assertOk();

    $hashes = PageView::query()->orderBy('id')->pluck('visitor_hash')->all();
    expect($hashes[0])->toBe($hashes[1])
        ->and($hashes[2])->not->toBe($hashes[0]);
});

it('derives a different hash for a different IP or user agent', function (): void {
    $hash = app(VisitorHash::class);
    $day = CarbonImmutable::parse('2026-12-28', 'Asia/Makassar');

    expect($hash->for('1.1.1.1', 'a', $day))->not->toBe($hash->for('1.1.1.2', 'a', $day))
        ->and($hash->for('1.1.1.1', 'a', $day))->not->toBe($hash->for('1.1.1.1', 'b', $day))
        ->and($hash->for('1.1.1.1', 'a', $day))->toBe($hash->for('1.1.1.1', 'a', $day))
        ->and($hash->for('1.1.1.1', 'a', $day))->not->toBe(hash('sha256', '1.1.1.1|a|2026-12-28'));
});

it('keeps external referrer hosts and drops its own host', function (): void {
    $this->withHeader('Referer', 'https://www.instagram.com/p/abc?igsh=123')->get('/')->assertOk();
    $this->withHeader('Referer', url('/shop'))->get('/')->assertOk();
    $this->withHeader('Referer', 'not a url')->get('/')->assertOk();

    expect(PageView::query()->orderBy('id')->pluck('referrer_host')->all())->toBe(['instagram.com', null, null]);
});

it('captures UTM parameters and strips the query string from the path', function (): void {
    $this->get('/shop?utm_source=Newsletter&utm_medium=email&utm_campaign=1-drop-akhir-tahun&sort=terbaru')->assertOk();

    $view = PageView::query()->sole();
    expect($view->path)->toBe('/shop')
        ->and($view->utm_source)->toBe('newsletter')
        ->and($view->utm_medium)->toBe('email')
        ->and($view->utm_campaign)->toBe('1-drop-akhir-tahun');
});

it('ignores UTM values that are not plain strings', function (): void {
    $this->get('/?utm_source[]=x&utm_campaign='.str_repeat('a', 150))->assertOk();

    $view = PageView::query()->sole();
    expect($view->utm_source)->toBeNull()
        ->and($view->utm_campaign)->toHaveLength(100);
});

it('links product page views to the product', function (): void {
    $product = catalogProduct(['slug' => 'kaos-borneo']);

    $this->get(route('products.show', $product))->assertOk();

    $view = PageView::query()->sole();
    expect($view->product_id)->toBe($product->id)
        ->and($view->path)->toBe('/produk/kaos-borneo');
});
