<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\ProductVariant;
use App\Support\Cart\CartLimits;
use Illuminate\Validation\ValidationException;

/** Pemeriksaan bersama Add/Update: varian bisa dibeli dan jumlah dalam batas stok & batas per produk. */
final readonly class CartQuantityRules
{
    public function __construct(private CartLimits $limits) {}

    /**
     * @throws ValidationException
     */
    public function assertAllowed(?ProductVariant $variant, int $quantity, int $alreadyInCart = 0): void
    {
        if ($variant === null || ! $variant->isPurchasable()) {
            throw self::error(__('store.cart.unavailable'));
        }

        if (! $variant->isInStock()) {
            throw self::error(__('store.cart.sold_out'));
        }

        if ($quantity < 1) {
            throw self::error(__('store.cart.invalid_quantity'));
        }

        $limit = $this->limits->limitFor($variant);
        if ($alreadyInCart + $quantity > $limit) {
            $message = $variant->stock >= $this->limits->maxPerItem()
                ? __('store.cart.max_per_item', ['max' => $this->limits->maxPerItem()])
                : __('store.cart.stock_limit', ['stock' => $variant->stock]);
            if ($alreadyInCart > 0) {
                $message .= ' '.__('store.cart.already_in_cart', ['count' => $alreadyInCart]);
            }

            throw self::error($message);
        }
    }

    public static function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['cart' => $message]);
    }
}
