<?php

declare(strict_types=1);

namespace App\Support\Analytics;

/**
 * Hasil dasbor analisis. Hanya berisi nilai skalar supaya bisa disimpan di cache
 * (cache.serializable_classes = false, objek tidak boleh di-unserialize).
 *
 * @phpstan-type Kpi array{key: string, value: int|float, previous: int|float, change: float|null, extra: int|null}
 * @phpstan-type TrendPoint array{label: string, title: string, visitors: int, views: int}
 * @phpstan-type PageRow array{path: string, views: int, visitors: int}
 * @phpstan-type ProductRow array{id: int, name: string, views: int, visitors: int}
 * @phpstan-type CartAddRow array{id: int, name: string, adds: int, quantity: int}
 * @phpstan-type SourceRow array{host: string|null, views: int, visitors: int}
 * @phpstan-type CampaignRow array{source: string|null, medium: string|null, campaign: string|null, views: int, visitors: int}
 * @phpstan-type DeviceRow array{device: string, views: int, visitors: int, share: float}
 * @phpstan-type ReportArray array{granularity: string, kpis: list<Kpi>, trend: list<TrendPoint>, pages: list<PageRow>, products: list<ProductRow>, cart_adds?: list<CartAddRow>, sources: list<SourceRow>, campaigns: list<CampaignRow>, devices: list<DeviceRow>}
 */
final readonly class AnalyticsReport
{
    /**
     * @param  'hour'|'day'|'month'  $granularity
     * @param  list<Kpi>  $kpis
     * @param  list<TrendPoint>  $trend
     * @param  list<PageRow>  $pages
     * @param  list<ProductRow>  $products
     * @param  list<CartAddRow>  $cartAdds
     * @param  list<SourceRow>  $sources
     * @param  list<CampaignRow>  $campaigns
     * @param  list<DeviceRow>  $devices
     */
    public function __construct(
        public string $granularity,
        public array $kpis,
        public array $trend,
        public array $pages,
        public array $products,
        public array $cartAdds,
        public array $sources,
        public array $campaigns,
        public array $devices,
    ) {}

    /** @return Kpi */
    public function kpi(string $key): array
    {
        foreach ($this->kpis as $kpi) {
            if ($kpi['key'] === $key) {
                return $kpi;
            }
        }

        return ['key' => $key, 'value' => 0, 'previous' => 0, 'change' => null, 'extra' => null];
    }

    public function hasTraffic(): bool
    {
        return $this->kpi('views')['value'] > 0;
    }

    /** @return ReportArray */
    public function toArray(): array
    {
        return [
            'granularity' => $this->granularity,
            'kpis' => $this->kpis,
            'trend' => $this->trend,
            'pages' => $this->pages,
            'products' => $this->products,
            'cart_adds' => $this->cartAdds,
            'sources' => $this->sources,
            'campaigns' => $this->campaigns,
            'devices' => $this->devices,
        ];
    }

    /** @param  ReportArray  $data */
    public static function fromArray(array $data): self
    {
        $granularity = in_array($data['granularity'], ['hour', 'day', 'month'], true) ? $data['granularity'] : 'day';

        return new self(
            $granularity,
            $data['kpis'],
            $data['trend'],
            $data['pages'],
            $data['products'],
            // Cache lama (sebelum Tahap 4) belum punya kunci ini.
            $data['cart_adds'] ?? [],
            $data['sources'],
            $data['campaigns'],
            $data['devices'],
        );
    }
}
