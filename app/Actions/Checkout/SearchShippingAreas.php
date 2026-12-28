<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Shipping\ShippingArea;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingUnavailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Pencarian wilayah untuk form alamat. Setiap wilayah yang pernah dikirim ke browser disimpan di
 * cache server; saat alamat disimpan, provinsi/kota/kecamatan/kode pos diambil dari cache itu
 * (find), jadi browser tidak bisa mengarang area ID atau nama wilayah.
 */
final readonly class SearchShippingAreas
{
    public const int MIN_QUERY = 3;

    private const int CACHE_DAYS = 7;

    public function __construct(private ShippingProvider $provider) {}

    /**
     * @return list<ShippingArea>
     *
     * @throws ValidationException kalau terlalu sering
     * @throws ShippingUnavailable
     */
    public function handle(string $query, string $ip): array
    {
        $query = trim((string) preg_replace('/\s+/u', ' ', $query));
        if (mb_strlen($query) < self::MIN_QUERY) {
            return [];
        }
        $query = mb_substr($query, 0, 80);

        $searchKey = 'shipping-area-search:'.$this->provider->name().':'.hash('sha256', mb_strtolower($query));
        /** @var list<array{id: string, province: string, city: string, district: string, postal_code: string}>|null $cached */
        $cached = Cache::get($searchKey);
        if (is_array($cached)) {
            return array_map(ShippingArea::fromArray(...), $cached);
        }

        $limiterKey = 'shipping-area-search:'.$ip;
        if (RateLimiter::tooManyAttempts($limiterKey, max(1, (int) config('shipping.area_search_per_minute')))) {
            throw ValidationException::withMessages(['form.area_query' => __('store.address.area_throttled', ['seconds' => RateLimiter::availableIn($limiterKey)])]);
        }
        RateLimiter::hit($limiterKey, 60);

        try {
            $areas = array_slice(array_values(array_filter(
                $this->provider->searchAreas($query),
                fn (ShippingArea $area): bool => $area->postalCode !== '' && $area->district !== '' && $area->city !== '' && $area->province !== '',
            )), 0, 20);
        } catch (ShippingUnavailable $exception) {
            Log::warning('Pencarian wilayah gagal', ['provider' => $this->provider->name(), 'message' => $exception->getMessage()]);

            throw $exception;
        }

        $until = now()->addDays(self::CACHE_DAYS);
        Cache::put($searchKey, array_map(fn (ShippingArea $area): array => $area->toArray(), $areas), $until);
        foreach ($areas as $area) {
            Cache::put($this->areaKey($area->id), $area->toArray(), $until);
        }

        return $areas;
    }

    /** Wilayah yang tadi dikirim ke browser; null kalau id tidak dikenal atau sudah lewat masa simpan. */
    public function find(string $id): ?ShippingArea
    {
        /** @var array{id: string, province: string, city: string, district: string, postal_code: string}|null $data */
        $data = Cache::get($this->areaKey($id));

        return is_array($data) ? ShippingArea::fromArray($data) : null;
    }

    private function areaKey(string $id): string
    {
        return 'shipping-area:'.$this->provider->name().':'.hash('sha256', $id);
    }
}
