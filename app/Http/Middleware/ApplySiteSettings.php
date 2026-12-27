<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SitePreview;
use App\Support\SiteSettings;
use App\Support\SiteTexts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pasang teks toko yang diganti dari CMS sebelum halaman dirender. Di route pratinjau, atau
 * halaman toko yang dibuka admin dengan `?pratinjau=1` (iframe editor tema), draf yang dipakai
 * supaya perubahan bisa dilihat sebelum terbit. Pengunjung biasa selalu mendapat versi terbit.
 */
final class ApplySiteSettings
{
    public function __construct(
        private readonly SitePreview $preview,
        private readonly SiteSettings $settings,
        private readonly Translator $translator,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $wantsPreview = $request->routeIs('admin.preview')
            || ($request->isMethod('GET') && $request->query('pratinjau') === '1');

        $this->preview->set($wantsPreview && $request->user()?->isAdmin() === true);
        $this->settings->refresh();

        $texts = $this->settings->texts();
        $locale = $this->translator->getLocale();
        // Grup harus dimuat dulu; kalau tidak, addLines membuat grup baru dan teks lain di file lang hilang.
        $this->translator->load('*', 'store', $locale);

        // Semua kunci yang bisa diganti selalu diisi (teks CMS atau bawaan dari file lang), supaya
        // proses yang melayani banyak request tidak membawa teks dari request sebelumnya.
        $defaults = $this->translator->getLoader()->load($locale, 'store');
        $lines = [];
        foreach (array_keys(SiteTexts::KEYS) as $key) {
            $default = Arr::get($defaults, substr($key, strlen('store.')));
            $lines[$key] = $texts[$key] ?? (is_string($default) ? $default : $key);
        }
        $this->translator->addLines($lines, $locale);

        return $next($request);
    }
}
