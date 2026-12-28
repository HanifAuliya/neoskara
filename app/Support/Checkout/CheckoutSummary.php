<?php

declare(strict_types=1);

namespace App\Support\Checkout;

use App\Shipping\ShippingRate;
use App\Support\Cart\CartContents;

/** Isi halaman checkout: barang, pilihan ongkir, dan total. Semua angka dari server. */
final readonly class CheckoutSummary
{
    /**
     * @param  list<ShippingRate>  $rates
     */
    public function __construct(
        public CartContents $contents,
        public array $rates,
        public ?ShippingRate $selectedRate,
        public ?string $shippingError,
        // Tujuan menurut penyedia ongkir, supaya pembeli bisa melihat kalau kode posnya salah.
        public ?string $destinationLabel = null,
    ) {}

    public function subtotal(): int
    {
        return $this->contents->subtotal();
    }

    public function shipping(): ?int
    {
        return $this->selectedRate?->price;
    }

    public function total(): ?int
    {
        return $this->selectedRate === null ? null : $this->subtotal() + $this->selectedRate->price;
    }

    public function canPlace(): bool
    {
        return ! $this->contents->isEmpty() && ! $this->contents->hasUnavailable() && $this->selectedRate !== null;
    }
}
