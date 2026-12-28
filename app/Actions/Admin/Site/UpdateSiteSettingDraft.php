<?php

declare(strict_types=1);

namespace App\Actions\Admin\Site;

use App\Models\SiteSetting;
use App\Support\SiteTexts;
use App\Support\StoreSettings;
use App\Support\Theme;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Simpan draf tema, teks, atau aturan toko. Nilai dirapikan lagi di sini, jadi isi asing tidak ikut tersimpan. */
final class UpdateSiteSettingDraft
{
    /**
     * @param  array<array-key, mixed>  $value
     */
    public function handle(string $key, array $value): SiteSetting
    {
        $normalized = match ($key) {
            'theme' => Theme::normalize($value),
            'texts' => SiteTexts::normalize($value),
            'store' => StoreSettings::normalize($value),
            default => throw new InvalidArgumentException("Pengaturan tidak dikenal: {$key}"),
        };

        return DB::transaction(function () use ($key, $normalized): SiteSetting {
            $setting = SiteSetting::for($key);
            $setting = SiteSetting::query()->whereKey($setting->id)->lockForUpdate()->firstOrFail();
            $setting->draft = $normalized;
            $setting->save();

            return $setting;
        });
    }
}
