<?php

declare(strict_types=1);

namespace App\Shipping;

use App\Models\Address;

/** Tujuan kiriman. Ongkir dihitung dari kode pos; nama wilayah hanya pelengkap. */
final readonly class ShippingDestination
{
    public function __construct(
        public string $postalCode,
        public string $district,
        public string $city,
        public string $province,
    ) {}

    public static function fromAddress(Address $address): self
    {
        return new self($address->postal_code, $address->district, $address->city, $address->province);
    }

    /** Untuk kunci cache: kode pos yang sama = tarif yang sama. */
    public function fingerprint(): string
    {
        return 'postal:'.$this->postalCode;
    }
}
