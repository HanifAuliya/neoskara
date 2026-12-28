<?php

declare(strict_types=1);

namespace App\Shipping;

/**
 * Penyedia ongkir (Biteship, PLAN.md bagian 18). Implementasi hanya menerjemahkan API ke
 * ShippingQuote; validasi, cache, dan pilihan kurir ada di GetShippingRates.
 */
interface ShippingProvider
{
    /** Nama singkat untuk dicatat di pesanan (`orders.shipping_provider`) dan kunci cache. */
    public function name(): string;

    /**
     * Tarif semua layanan kurir dari asal toko ke kode pos tujuan.
     *
     * @param  list<string>  $couriers  kode kurir, mis. ['jne', 'jnt']
     * @param  int  $itemValue  nilai barang (rupiah), diminta sebagian API; tidak menambah biaya tanpa asuransi
     * @return ShippingQuote tanpa layanan kalau tidak ada kurir yang melayani tujuan itu
     *
     * @throws ShippingUnavailable kalau API tidak bisa dihubungi atau menolak permintaan
     */
    public function rates(ShippingDestination $destination, int $weightGrams, array $couriers, int $itemValue): ShippingQuote;
}
