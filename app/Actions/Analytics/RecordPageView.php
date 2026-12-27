<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Enums\DeviceType;
use App\Models\PageView;
use App\Models\Product;
use App\Models\User;
use App\Support\Analytics\VisitorHash;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Mencatat satu tampilan halaman. Apakah request layak dicatat (bot, admin, DNT, dll.) diputuskan
 * middleware TrackPageView; di sini hanya data yang disimpan, dan sengaja sesedikit mungkin.
 */
final class RecordPageView
{
    private const array UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign'];

    public function __construct(private readonly VisitorHash $hash) {}

    public function handle(Request $request): PageView
    {
        $now = now();
        $routeName = $request->route()?->getName();
        $user = $request->user();

        $attributes = [
            'path' => self::normalizePath($request->path()),
            'route_name' => $routeName,
            'product_id' => $routeName === 'products.show' ? $this->productId($request) : null,
            'visitor_hash' => $this->hash->for((string) $request->ip(), (string) $request->userAgent(), $now),
            'referrer_host' => self::referrerHost($request),
            'device' => DeviceType::fromUserAgent((string) $request->userAgent()),
            'user_id' => $user instanceof User ? $user->id : null,
            'created_at' => $now,
        ];

        foreach (self::UTM_KEYS as $key) {
            $attributes[$key] = self::utm($request->query($key));
        }

        return PageView::query()->create($attributes);
    }

    public static function normalizePath(string $path): string
    {
        $path = '/'.trim($path, '/');

        return mb_substr($path, 0, 255);
    }

    /** Hanya host situs luar; perpindahan antarhalaman di toko sendiri bukan "sumber kunjungan". */
    public static function referrerHost(Request $request): ?string
    {
        $referrer = $request->headers->get('referer');
        if (! is_string($referrer) || $referrer === '') {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = Str::lower($host);
        $ownHosts = array_filter([Str::lower($request->getHost()), Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST))]);
        $strip = fn (string $value): string => Str::startsWith($value, 'www.') ? substr($value, 4) : $value;

        if (in_array($strip($host), array_map($strip, $ownHosts), true)) {
            return null;
        }

        return mb_substr($strip($host), 0, 255);
    }

    private static function utm(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = Str::lower(trim($value));

        return $value === '' ? null : mb_substr($value, 0, 100);
    }

    private function productId(Request $request): ?int
    {
        $slug = $request->route('product');
        if ($slug instanceof Product) {
            return $slug->id;
        }

        if (! is_string($slug)) {
            return null;
        }

        $id = Product::query()->where('slug', $slug)->value('id');

        return is_int($id) || is_numeric($id) ? (int) $id : null;
    }
}
