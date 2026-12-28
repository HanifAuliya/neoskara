<?php

declare(strict_types=1);

namespace App\Support\Cart;

use App\Models\ProductVariant;
use App\Support\SiteSettings;
use App\Support\StoreSettings;

/** Batas jumlah di keranjang: dari CMS kalau diatur, selain itu dari config/cart.php. */
final readonly class CartLimits
{
    public function __construct(private SiteSettings $settings) {}

    public function maxPerItem(): int
    {
        $max = $this->settings->store()['max_per_item'] ?? (int) config('cart.max_per_item');

        return max(1, min($max, StoreSettings::maxPerItemLimit()));
    }

    public function maxLines(): int
    {
        return max(1, (int) config('cart.max_lines'));
    }

    /** Jumlah terbanyak yang boleh ada di keranjang untuk varian ini (0 = tidak bisa dibeli). */
    public function limitFor(ProductVariant $variant): int
    {
        return max(0, min($variant->stock, $this->maxPerItem()));
    }
}
