<?php

declare(strict_types=1);

namespace App\Shipping;

/** Satu wilayah (kecamatan + kode pos) dari API ongkir. `id` disimpan di `addresses.area_id`. */
final readonly class ShippingArea
{
    public function __construct(
        public string $id,
        public string $province,
        public string $city,
        public string $district,
        public string $postalCode,
    ) {}

    public function label(): string
    {
        return "{$this->district}, {$this->city}, {$this->province} {$this->postalCode}";
    }

    /** @return array{id: string, province: string, city: string, district: string, postal_code: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'province' => $this->province, 'city' => $this->city, 'district' => $this->district, 'postal_code' => $this->postalCode];
    }

    /** @param  array{id: string, province: string, city: string, district: string, postal_code: string}  $data */
    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['province'], $data['city'], $data['district'], $data['postal_code']);
    }
}
