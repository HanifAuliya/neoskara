<?php

declare(strict_types=1);

namespace App\Actions\Account\Addresses;

use App\Rules\IndonesianPhone;

/** Isian alamat yang sudah lolos validasi, dirapikan sebelum disimpan. */
final readonly class AddressData
{
    public function __construct(
        public string $label,
        public string $recipientName,
        public string $phone,
        public string $province,
        public string $city,
        public string $district,
        public string $postalCode,
        public string $street,
        // ID wilayah dari API ongkir; null = alamat lama/teks bebas (ongkir pakai kode pos).
        public ?string $areaId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $text = fn (string $key): string => trim((string) preg_replace('/\s+/u', ' ', (string) ($input[$key] ?? '')));

        return new self(
            label: $text('label'),
            recipientName: $text('recipient_name'),
            phone: IndonesianPhone::normalize((string) ($input['phone'] ?? '')),
            province: $text('province'),
            city: $text('city'),
            district: $text('district'),
            postalCode: $text('postal_code'),
            street: $text('street'),
            areaId: $text('area_id') === '' ? null : $text('area_id'),
        );
    }

    /**
     * @return array<string, string>
     */
    public function toAttributes(): array
    {
        return [
            'label' => $this->label,
            'recipient_name' => $this->recipientName,
            'phone' => $this->phone,
            'province' => $this->province,
            'city' => $this->city,
            'district' => $this->district,
            'postal_code' => $this->postalCode,
            'street' => $this->street,
        ];
    }
}
