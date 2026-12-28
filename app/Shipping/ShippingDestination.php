<?php

declare(strict_types=1);

namespace App\Shipping;

use App\Models\Address;

final readonly class ShippingDestination
{
    public function __construct(
        public string $postalCode,
        public string $district,
        public string $city,
        public string $province,
        // ID wilayah dari API ongkir; null untuk alamat lama yang belum dipilih ulang dari daftar wilayah.
        public ?string $areaId = null,
    ) {}

    public static function fromAddress(Address $address): self
    {
        return new self($address->postal_code, $address->district, $address->city, $address->province, $address->area_id);
    }

    /** Untuk kunci cache: tujuan yang sama = tarif yang sama. */
    public function fingerprint(): string
    {
        return $this->areaId !== null && $this->areaId !== ''
            ? 'area:'.$this->areaId
            : 'postal:'.$this->postalCode.':'.mb_strtolower($this->district.'|'.$this->city);
    }
}
