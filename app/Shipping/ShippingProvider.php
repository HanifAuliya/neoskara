<?php

declare(strict_types=1);

namespace App\Shipping;

/**
 * Penyedia ongkir (RajaOngkir/Komerce atau Biteship, lihat PLAN.md bagian 11). Implementasi
 * hanya menerjemahkan API ke ShippingRate; validasi, cache, dan pilihan kurir ada di GetShippingRates.
 */
interface ShippingProvider
{
    /** Nama singkat untuk dicatat di pesanan (`orders.shipping_provider`) dan kunci cache. */
    public function name(): string;

    /**
     * Tarif semua layanan kurir dari asal toko ke tujuan.
     *
     * @param  list<string>  $couriers  kode kurir, mis. ['jne', 'jnt']
     * @return list<ShippingRate>
     *
     * @throws ShippingUnavailable kalau API tidak bisa dihubungi atau menolak permintaan
     */
    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers): array;
}
