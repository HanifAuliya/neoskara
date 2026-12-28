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
     * @param  int  $itemValue  nilai barang (rupiah), diminta sebagian API; tidak menambah biaya tanpa asuransi
     * @return list<ShippingRate> kosong kalau tidak ada kurir yang melayani tujuan itu
     *
     * @throws ShippingUnavailable kalau API tidak bisa dihubungi atau menolak permintaan
     */
    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers, int $itemValue): array;

    /**
     * Cari wilayah (kecamatan/kota/kode pos) untuk isian alamat.
     *
     * @return list<ShippingArea>
     *
     * @throws ShippingUnavailable
     */
    public function searchAreas(string $query): array;
}
