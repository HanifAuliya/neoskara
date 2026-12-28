<?php

declare(strict_types=1);

namespace App\Shipping\Biteship;

use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingQuote;
use App\Shipping\ShippingRate;
use App\Shipping\ShippingUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Ongkir lewat Biteship (https://biteship.com/en/docs/api/rates/retrieve), mode kode pos: pembeli
 * hanya mengetik kode pos, dan nama tujuan menurut Biteship ditampilkan supaya kode pos yang salah
 * ketahuan. API key hanya dari .env (`BITESHIP_API_KEY`), tidak pernah ke browser.
 */
final readonly class BiteshipShippingProvider implements ShippingProvider
{
    // Bukan gangguan: tujuan tidak dilayani kurir mana pun / kode pos tidak dikenal. Checkout menampilkan "tidak ada kurir".
    private const array NO_RATE_CODES = [40001001, 40001010];

    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $originPostalCode,
        private int $timeoutSeconds = 8,
    ) {}

    public function name(): string
    {
        return 'biteship';
    }

    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers, int $itemValue): ShippingQuote
    {
        $body = [
            'origin_postal_code' => (int) $this->originPostalCode,
            'destination_postal_code' => (int) $destination->postalCode,
            'couriers' => implode(',', $couriers),
            'items' => [[
                'name' => 'Pakaian Neoskara',
                'category' => 'fashion',
                'value' => max(1, $itemValue),
                'weight' => max(1, $weightGrams),
                'quantity' => 1,
            ]],
        ];

        $response = $this->send(fn (PendingRequest $request): Response => $request->post('/v1/rates/couriers', $body));
        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ($json['success'] ?? false) !== true) {
            $code = is_array($json) ? (int) ($json['code'] ?? 0) : 0;
            if (in_array($code, self::NO_RATE_CODES, true)) {
                return new ShippingQuote([]);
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

        return new ShippingQuote($rates, $this->destinationLabel($json['destination'] ?? null));
    }

    private function destinationLabel(mixed $destination): ?string
    {
        if (! is_array($destination)) {
            return null;
        }

        $parts = array_values(array_filter(array_map(
            fn (string $key): string => trim((string) ($destination[$key] ?? '')),
            ['administrative_division_level_3_name', 'administrative_division_level_2_name', 'administrative_division_level_1_name'],
        )));
        if ($parts === []) {
            return null;
        }

        return trim(implode(', ', $parts).' '.trim((string) ($destination['postal_code'] ?? '')));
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
