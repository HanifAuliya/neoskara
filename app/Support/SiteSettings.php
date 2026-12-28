<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SiteSetting;

/**
 * Tema dan teks situs untuk request ini: versi terbit untuk pengunjung, draf saat pratinjau CMS.
 * Dibaca sekali per request (scoped).
 *
 * @phpstan-import-type ThemeData from Theme
 */
final class SiteSettings
{
    /** @var array<string, array<string, array<array-key, mixed>>> per kolom (draft/published) */
    private array $values = [];

    public function __construct(private readonly SitePreview $preview) {}

    /** Lupakan nilai yang sudah dibaca (awal request baru). */
    public function refresh(): void
    {
        $this->values = [];
    }

    /**
     * @return ThemeData
     */
    public function theme(): array
    {
        return Theme::normalize($this->value('theme'));
    }

    /**
     * @return array<string, string>
     */
    public function texts(): array
    {
        return SiteTexts::normalize($this->value('texts'));
    }

    /**
     * @return array{max_per_item?: int}
     */
    public function store(): array
    {
        return StoreSettings::normalize($this->value('store'));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function value(string $key): array
    {
        $column = $this->preview->active() ? 'draft' : 'published';

        if (! isset($this->values[$column])) {
            $this->values[$column] = [];
            foreach (SiteSetting::query()->whereIn('key', SiteSetting::KEYS)->get() as $setting) {
                $this->values[$column][$setting->key] = $setting->{$column} ?? [];
            }
        }

        return $this->values[$column][$key] ?? [];
    }
}
