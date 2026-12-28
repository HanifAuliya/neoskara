<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingQuote;
use App\Shipping\ShippingRate;
use App\Shipping\ShippingUnavailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Tarif ongkir dari penyedia, disaring (hanya kurir yang diizinkan, harga masuk akal) dan
 * disimpan di cache sebentar. Dipakai halaman checkout dan PlaceOrder, jadi harga yang dibayar
 * selalu berasal dari server, bukan dari pilihan yang dikirim browser.
 */
final readonly class GetShippingRates
{
    public function __construct(private ShippingProvider $provider) {}

    /**
     * @return ShippingQuote layanan urut dari termurah
     *
     * @throws ShippingUnavailable
     */
    public function handle(ShippingDestination $destination, int $weightGrams, int $itemValue = 0): ShippingQuote
    {
        $couriers = $this->couriers();
        $weightGrams = max(1, $weightGrams);
        // Nilai barang tidak masuk kunci cache: tanpa asuransi/COD tarifnya tidak bergantung pada nilai.
        $key = 'shipping-rates:'.hash('sha256', implode('|', [
            $this->provider->name(),
            (string) config('shipping.origin.postal_code'),
            $destination->fingerprint(),
            $weightGrams,
            implode(',', $couriers),
        ]));

        /** @var array{rates: list<array{courier_code: string, courier_name: string, service_code: string, service_name: string, price: int, etd: string|null}>, destination: string|null}|null $cached */
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return new ShippingQuote(array_map(ShippingRate::fromArray(...), $cached['rates']), $cached['destination']);
        }

        try {
            $answer = $this->provider->rates($destination, $weightGrams, $couriers, $itemValue);
            $quote = new ShippingQuote($this->clean($answer->rates, $couriers), $answer->destinationLabel);
        } catch (ShippingUnavailable $exception) {
            Log::warning('Ongkir tidak tersedia', ['provider' => $this->provider->name(), 'message' => $exception->getMessage()]);

            throw $exception;
        }

        // Jawaban kosong tidak disimpan: bisa jadi gangguan sesaat di penyedia.
        if ($quote->rates !== []) {
            Cache::put($key, [
                'rates' => array_map(fn (ShippingRate $rate): array => $rate->toArray(), $quote->rates),
                'destination' => $quote->destinationLabel,
            ], now()->addMinutes(max(1, (int) config('shipping.cache_minutes'))));
        }

        return $quote;
    }

    /** @throws ShippingUnavailable */
    public function find(ShippingDestination $destination, int $weightGrams, int $itemValue, string $key): ?ShippingRate
    {
        foreach ($this->handle($destination, $weightGrams, $itemValue)->rates as $rate) {
            if ($rate->key() === $key) {
                return $rate;
            }
        }

        return null;
    }

    public function providerName(): string
    {
        return $this->provider->name();
    }

    /**
     * @param  list<ShippingRate>  $rates
     * @param  list<string>  $couriers
     * @return list<ShippingRate>
     */
    private function clean(array $rates, array $couriers): array
    {
        $maxPrice = (int) config('shipping.max_price');
        $clean = [];
        foreach ($rates as $rate) {
            if (! in_array($rate->courierCode, $couriers, true) || $rate->price <= 0 || $rate->price > $maxPrice) {
                continue;
            }
            $clean[$rate->key()] ??= $rate;
        }

        $clean = array_values($clean);
        usort($clean, fn (ShippingRate $a, ShippingRate $b): int => [$a->price, $a->key()] <=> [$b->price, $b->key()]);

        return $clean;
    }

    /** @return list<string> */
    private function couriers(): array
    {
        /** @var list<string> $couriers */
        $couriers = (array) config('shipping.couriers');

        return array_values(array_unique(array_map(mb_strtolower(...), $couriers)));
    }
}
