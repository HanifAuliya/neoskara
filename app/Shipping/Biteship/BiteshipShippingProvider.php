<?php

declare(strict_types=1);

namespace App\Shipping\Biteship;

use App\Shipping\ShippingArea;
use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingRate;
use App\Shipping\ShippingUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Ongkir lewat Biteship (https://biteship.com/en/docs/api/rates/retrieve).
 * Mode area ID (akurasi tinggi) kalau asal dan tujuan sama-sama punya area ID dari Maps API,
 * selain itu mode kode pos. API key hanya dari .env (`BITESHIP_API_KEY`), tidak pernah ke browser.
 */
final readonly class BiteshipShippingProvider implements ShippingProvider
{
    // Bukan gangguan: tujuan tidak dilayani kurir mana pun / kode pos tidak dikenal. Checkout menampilkan "tidak ada kurir".
    private const array NO_RATE_CODES = [40001001, 40001010];

    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private ?string $originAreaId,
        private string $originPostalCode,
        private int $timeoutSeconds = 8,
    ) {}

    public function name(): string
    {
        return 'biteship';
    }

    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers, int $itemValue): array
    {
        $body = [
            'couriers' => implode(',', $couriers),
            'items' => [[
                'name' => 'Pakaian Neoskara',
                'category' => 'fashion',
                'value' => max(1, $itemValue),
                'weight' => max(1, $weightGrams),
                'quantity' => 1,
            ]],
        ];

        if ($this->originAreaId !== null && $this->originAreaId !== '' && $destination->areaId !== null && $destination->areaId !== '') {
            $body['origin_area_id'] = $this->originAreaId;
            $body['destination_area_id'] = $destination->areaId;
        } else {
            $body['origin_postal_code'] = (int) $this->originPostalCode;
            $body['destination_postal_code'] = (int) $destination->postalCode;
        }

        $response = $this->send(fn (PendingRequest $request): Response => $request->post('/v1/rates/couriers', $body));
        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ($json['success'] ?? false) !== true) {
            $code = is_array($json) ? (int) ($json['code'] ?? 0) : 0;
            if (in_array($code, self::NO_RATE_CODES, true)) {
                return [];
            }

            throw new ShippingUnavailable("Biteship rates gagal (HTTP {$response->status()}, kode {$code}).");
        }

        $rates = [];
        foreach ((array) ($json['pricing'] ?? []) as $entry) {
            $rate = is_array($entry) ? $this->rate($entry) : null;
            if ($rate !== null) {
                $rates[] = $rate;
            }
        }

        return $rates;
    }

    public function searchAreas(string $query): array
    {
        $response = $this->send(fn (PendingRequest $request): Response => $request->get('/v1/maps/areas', [
            'countries' => 'ID',
            'input' => $query,
            'type' => 'single',
        ]));
        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ($json['success'] ?? false) !== true) {
            throw new ShippingUnavailable("Biteship maps gagal (HTTP {$response->status()}).");
        }

        $areas = [];
        foreach ((array) ($json['areas'] ?? []) as $entry) {
            if (! is_array($entry) || ! is_string($entry['id'] ?? null) || $entry['id'] === '') {
                continue;
            }
            $postal = (string) ($entry['postal_code'] ?? '');
            $areas[] = new ShippingArea(
                id: $entry['id'],
                province: (string) ($entry['administrative_division_level_1_name'] ?? ''),
                city: (string) ($entry['administrative_division_level_2_name'] ?? ''),
                district: (string) ($entry['administrative_division_level_3_name'] ?? ''),
                postalCode: preg_match('/^\d{5}$/', $postal) === 1 ? $postal : '',
            );
        }

        return $areas;
    }

    /** @param  array<mixed>  $entry */
    private function rate(array $entry): ?ShippingRate
    {
        $courier = $entry['courier_code'] ?? null;
        $service = $entry['courier_service_code'] ?? null;
        $price = $entry['price'] ?? null;
        // Harga harus bilangan bulat rupiah; pecahan atau teks = jawaban tidak dipercaya.
        if (! is_string($courier) || ! is_string($service) || ! is_int($price)) {
            return null;
        }

        return new ShippingRate(
            courierCode: mb_strtolower($courier),
            courierName: (string) ($entry['courier_name'] ?? mb_strtoupper($courier)),
            serviceCode: mb_strtolower($service),
            serviceName: (string) ($entry['courier_service_name'] ?? $service),
            price: $price,
            etd: $this->etd($entry),
        );
    }

    /** @param  array<mixed>  $entry */
    private function etd(array $entry): ?string
    {
        $range = trim((string) ($entry['shipment_duration_range'] ?? ''));
        if ($range === '') {
            return null;
        }

        $unit = match ((string) ($entry['shipment_duration_unit'] ?? 'days')) {
            'hours' => 'jam',
            default => 'hari',
        };

        return str_replace(' ', '', $range).' '.$unit;
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(callable $call): Response
    {
        $request = Http::baseUrl($this->baseUrl)
            ->withHeaders(['Authorization' => $this->apiKey])
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeoutSeconds)
            ->connectTimeout(5)
            ->retry(2, 300, fn ($exception): bool => $exception instanceof ConnectionException, throw: false);

        try {
            return $call($request);
        } catch (ConnectionException $exception) {
            throw new ShippingUnavailable('Biteship tidak bisa dihubungi: '.$exception->getMessage(), previous: $exception);
        }
    }
}
