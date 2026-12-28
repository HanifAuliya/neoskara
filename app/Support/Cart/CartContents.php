<?php

declare(strict_types=1);

namespace App\Support\Cart;

final readonly class CartContents
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(public array $lines) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** Total kuantitas semua baris (sama dengan badge navbar). */
    public function count(): int
    {
        return array_sum(array_map(fn (CartLine $line): int => $line->quantity, $this->lines));
    }

    /** Subtotal hanya dari baris yang masih bisa dibeli. */
    public function subtotal(): int
    {
        return array_sum(array_map(
            fn (CartLine $line): int => $line->isAvailable() ? $line->lineTotal() : 0,
            $this->lines,
        ));
    }

    /** Berat (gram) baris yang masih bisa dibeli, untuk ongkir. */
    public function weight(): int
    {
        return array_sum(array_map(
            fn (CartLine $line): int => $line->isAvailable() ? $line->lineWeight() : 0,
            $this->lines,
        ));
    }

    public function hasUnavailable(): bool
    {
        foreach ($this->lines as $line) {
            if (! $line->isAvailable()) {
                return true;
            }
        }

        return false;
    }
}
