<?php

declare(strict_types=1);

namespace App\Shipping;

/** Jawaban cek ongkir: layanan kurir + tujuan menurut penyedia (untuk dicek pembeli, mis. kode pos salah ketik). */
final readonly class ShippingQuote
{
    /**
     * @param  list<ShippingRate>  $rates
     */
    public function __construct(
        public array $rates,
        // Mis. "Pandawan, Hulu Sungai Tengah, Kalimantan Selatan 71352"; null kalau penyedia tidak memberi.
        public ?string $destinationLabel = null,
    ) {}
}
