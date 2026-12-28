<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductImage;
use App\Support\Cart\CartContents;
use App\Support\Cart\CartLimits;
use App\Support\Cart\CartLine;

/** Isi keranjang untuk ditampilkan (read-only). Harga, stok, dan status dibaca ulang dari varian. */
final readonly class GetCartContents
{
    public function __construct(private CartLimits $limits) {}

    public function handle(?Cart $cart): CartContents
    {
        if ($cart === null) {
            return new CartContents([]);
        }

        $items = CartItem::query()
            ->where('cart_id', $cart->id)
            ->orderBy('id')
            ->with(['variant' => fn ($query) => $query->with([
                'product' => fn ($query) => $query->with('images'),
                'color',
                'size',
            ])])
            ->get();

        $lines = [];
        foreach ($items as $item) {
            $variant = $item->variant;
            if ($variant === null) {
                continue;
            }

            $product = $variant->product;
            $status = match (true) {
                ! $variant->isPurchasable() => CartLine::UNAVAILABLE,
                ! $variant->isInStock() => CartLine::SOLD_OUT,
                default => CartLine::OK,
            };

            $lines[] = new CartLine(
                itemId: $item->id,
                variantId: $variant->id,
                productName: $product->name ?? __('store.cart.removed_product'),
                productSlug: $status === CartLine::UNAVAILABLE ? null : $product?->slug,
                colorName: $variant->color->name,
                sizeCode: $variant->size->code,
                image: $product === null ? null : $this->image($product->images->all(), $variant->color_id),
                unitPrice: $variant->price,
                compareAtPrice: $variant->compare_at_price !== null && $variant->compare_at_price > $variant->price
                    ? $variant->compare_at_price
                    : null,
                quantity: $item->quantity,
                maxQuantity: $this->limits->limitFor($variant),
                status: $status,
                weightGrams: $variant->weight_grams,
            );
        }

        return new CartContents($lines);
    }

    /**
     * Foto untuk warna varian kalau ada, selain itu foto pertama produk.
     *
     * @param  list<ProductImage>  $images
     */
    private function image(array $images, int $colorId): ?ProductImage
    {
        foreach ($images as $image) {
            if ($image->color_id === $colorId) {
                return $image;
            }
        }

        return $images[0] ?? null;
    }
}
