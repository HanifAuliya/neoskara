<?php

declare(strict_types=1);

namespace App\Support\Cart;

use App\Models\ProductImage;

/** Satu baris keranjang siap tampil. Harga selalu dari varian saat ini. */
final readonly class CartLine
{
    public const string OK = 'ok';

    public const string SOLD_OUT = 'sold_out';

    public const string UNAVAILABLE = 'unavailable';

    /**
     * @param  self::OK|self::SOLD_OUT|self::UNAVAILABLE  $status
     */
    public function __construct(
        public int $itemId,
        public int $variantId,
        public string $productName,
        public ?string $productSlug,
        public string $colorName,
        public string $sizeCode,
        public ?ProductImage $image,
        public int $unitPrice,
        public ?int $compareAtPrice,
        public int $quantity,
        public int $maxQuantity,
        public string $status,
        public int $weightGrams = 0,
    ) {}

    public function isAvailable(): bool
    {
        return $this->status === self::OK;
    }

    /** Jumlah di keranjang melebihi stok/batas saat ini (dipakai tampilan admin; halaman keranjang langsung menyesuaikan). */
    public function exceedsLimit(): bool
    {
        return $this->isAvailable() && $this->quantity > $this->maxQuantity;
    }

    public function lineWeight(): int
    {
        return $this->weightGrams * $this->quantity;
    }

    public function lineTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}
