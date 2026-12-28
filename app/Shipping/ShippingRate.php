<?php

declare(strict_types=1);

namespace App\Shipping;

/** Satu layanan kurir dengan tarifnya (integer rupiah). */
final readonly class ShippingRate
{
    public function __construct(
        public string $courierCode,
        public string $courierName,
        public string $serviceCode,
        public string $serviceName,
        public int $price,
        public ?string $etd = null,
    ) {}

    /** Kunci pilihan di checkout, mis. `jne:reg`. */
    public function key(): string
    {
        return $this->courierCode.':'.$this->serviceCode;
    }

    /**
     * @return array{courier_code: string, courier_name: string, service_code: string, service_name: string, price: int, etd: string|null}
     */
    public function toArray(): array
    {
        return [
            'courier_code' => $this->courierCode,
            'courier_name' => $this->courierName,
            'service_code' => $this->serviceCode,
            'service_name' => $this->serviceName,
            'price' => $this->price,
            'etd' => $this->etd,
        ];
    }

    /**
     * @param  array{courier_code: string, courier_name: string, service_code: string, service_name: string, price: int, etd: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['courier_code'], $data['courier_name'], $data['service_code'], $data['service_name'], $data['price'], $data['etd']);
    }
}
