<?php

declare(strict_types=1);

namespace App\Shipping\Fake;

use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingRate;
use App\Shipping\ShippingUnavailable;

/**
 * Tarif tiruan untuk lokal dan test, dipakai sampai penyedia ongkir dipilih. Angkanya tetap
 * (per kg dibulatkan ke atas, lebih murah di Kalimantan Selatan) supaya test bisa menghitung hasil.
 * Tidak pernah dipakai di production (lihat AppServiceProvider).
 */
final class FakeShippingProvider implements ShippingProvider
{
    /** @var array<string, array{name: string, services: list<array{0: string, 1: string, 2: int, 3: string}>}> */
    public const array TABLE = [
        'jne' => ['name' => 'JNE', 'services' => [['reg', 'Reguler', 14000, '2-3 hari'], ['yes', 'YES', 26000, '1 hari']]],
        'jnt' => ['name' => 'J&T Express', 'services' => [['ez', 'EZ', 13000, '2-4 hari']]],
        'sicepat' => ['name' => 'SiCepat', 'services' => [['reg', 'REG', 12500, '2-3 hari']]],
        'pos' => ['name' => 'POS Indonesia', 'services' => [['kilat', 'Pos Kilat Khusus', 11000, '3-5 hari']]],
        'anteraja' => ['name' => 'AnterAja', 'services' => [['reg', 'Regular', 12000, '2-4 hari']]],
    ];

    // Kode pos Kalimantan Selatan diawali 70–72.
    private const string LOCAL_POSTAL_PATTERN = '/^7[0-2]/';

    private bool $failing = false;

    public function name(): string
    {
        return 'fake';
    }

    /** Untuk test: buat seolah API ongkir sedang tidak bisa dihubungi. */
    public function fail(bool $failing = true): void
    {
        $this->failing = $failing;
    }

    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers): array
    {
        if ($this->failing) {
            throw new ShippingUnavailable('Fake shipping provider set to fail.');
        }

        $kilograms = max(1, (int) ceil($weightGrams / 1000));
        $local = preg_match(self::LOCAL_POSTAL_PATTERN, $destination->postalCode) === 1;

        $rates = [];
        foreach ($couriers as $code) {
            $courier = self::TABLE[$code] ?? null;
            if ($courier === null) {
                continue;
            }
            foreach ($courier['services'] as [$service, $serviceName, $perKg, $etd]) {
                $rates[] = new ShippingRate($code, $courier['name'], $service, $serviceName, self::price($perKg, $kilograms, $local), $etd);
            }
        }

        return $rates;
    }

    public static function price(int $perKg, int $kilograms, bool $local): int
    {
        return ($local ? intdiv($perKg, 2) : $perKg) * $kilograms;
    }
}
