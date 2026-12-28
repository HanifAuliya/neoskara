<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Analytics\RecordPageView;
use App\Models\User;
use App\Support\SitePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Analitik toko tanpa cookie. Pencatatan dilakukan di terminate() (setelah respons terkirim)
 * dan dibungkus try/catch, jadi analitik tidak pernah memperlambat atau merusak halaman.
 */
final class TrackPageView
{
    /** Bot, crawler, pratinjau tautan, dan browser otomatis. */
    private const string BOT_PATTERN = '/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|java\/|go-http|axios|node-fetch|scrapy|phantom|selenium|puppeteer|playwright|facebookexternalhit|whatsapp|telegram|discord|embedly|vkshare|bingpreview|feedfetcher|validator/i';

    /** Route yang alamatnya memuat token rahasia: tidak boleh masuk tabel analitik. */
    private const array SENSITIVE_ROUTES = [
        'password.reset',
        'verification.verify',
        'newsletter.confirm',
        'newsletter.unsubscribe',
    ];

    public function __construct(
        private readonly RecordPageView $record,
        private readonly SitePreview $preview,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($this->shouldRecord($request, $response)) {
                $this->record->handle($request);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        if (! config('analytics.enabled') || ! $request->isMethod('GET')) {
            return false;
        }

        if (! $response->isSuccessful() || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'livewire*', 'up') || $request->headers->has('X-Livewire')) {
            return false;
        }

        if ($request->routeIs(...self::SENSITIVE_ROUTES)) {
            return false;
        }

        // Halaman akun (profil, alamat, pesanan nanti) bersifat pribadi: tidak dicatat sama sekali.
        if ($request->routeIs('account', 'account.*')) {
            return false;
        }

        // Pratinjau CMS (iframe editor / ?pratinjau=1) bukan kunjungan.
        if ($this->preview->active() || $request->query('pratinjau') !== null) {
            return false;
        }

        if ($this->isPrefetch($request) || $this->optedOut($request) || $this->isBot($request)) {
            return false;
        }

        $user = $request->user();

        return ! ($user instanceof User && $user->isAdmin());
    }

    private function isPrefetch(Request $request): bool
    {
        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            $value = strtolower((string) $request->headers->get($header));
            if (str_contains($value, 'prefetch') || str_contains($value, 'preview') || str_contains($value, 'prerender')) {
                return true;
            }
        }

        return false;
    }

    /** Do Not Track dan Global Privacy Control dihormati: tidak dicatat sama sekali. */
    private function optedOut(Request $request): bool
    {
        return $request->headers->get('DNT') === '1' || $request->headers->get('Sec-GPC') === '1';
    }

    private function isBot(Request $request): bool
    {
        $userAgent = (string) $request->userAgent();

        return $userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }
}
