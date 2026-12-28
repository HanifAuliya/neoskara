<?php

declare(strict_types=1);

namespace App\Shipping;

/** Dipasang kalau penyedia ongkir salah diatur: checkout menampilkan "ongkir tidak tersedia", bukan error 500. */
final readonly class UnavailableShippingProvider implements ShippingProvider
{
    public function __construct(private string $reason) {}

    public function name(): string
    {
        return 'unavailable';
    }

    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers, int $itemValue): array
    {
        throw new ShippingUnavailable($this->reason);
    }

    public function searchAreas(string $query): array
    {
        throw new ShippingUnavailable($this->reason);
    }
}
