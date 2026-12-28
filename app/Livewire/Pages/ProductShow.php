<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Analytics\RecordCartAddition;
use App\Actions\Cart\AddToCart;
use App\Actions\Catalog\GetProductDetail;
use App\Actions\Catalog\GetRelatedProducts;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use App\Support\Cart\CartLimits;
use App\Support\Cart\CartResolver;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Throwable;

/**
 * Halaman produk. Pilihan warna & ukuran diurus Alpine di sisi browser; tombol keranjang hanya
 * mengirim id varian dan jumlah. Harga, stok, dan status produk dibaca ulang di AddToCart.
 */
class ProductShow extends Component
{
    #[Locked]
    public string $slug;

    public function mount(string $product): void
    {
        $this->slug = $product;
    }

    /**
     * Dipanggil dari Alpine (`$wire.addToCart`). Tidak merender ulang halaman; hasilnya dikembalikan
     * ke browser untuk panel "ditambahkan ke keranjang".
     *
     * @return array{ok: bool, message?: string, item?: array{name: string, variant: string, quantity: int, price: string, image: string|null, alt: string}}
     */
    #[Renderless]
    public function addToCart(mixed $variantId, mixed $quantity, AddToCart $addToCart, CartResolver $carts): array
    {
        if (! is_int($variantId) || ! is_int($quantity)) {
            return ['ok' => false, 'message' => __('store.cart.invalid_quantity')];
        }

        try {
            $item = $addToCart->handle($variantId, $quantity, (string) request()->ip());
        } catch (ValidationException $exception) {
            return ['ok' => false, 'message' => (string) collect($exception->errors())->flatten()->first()];
        }

        /** @var ProductVariant $variant */
        $variant = $item->variant;

        try {
            app(RecordCartAddition::class)->handle($variant, $quantity, request());
        } catch (Throwable $exception) {
            report($exception);
        }

        $this->dispatch('cart-updated', count: $carts->count());

        $image = $variant->product?->images->firstWhere('color_id', $variant->color_id) ?? $variant->product?->images->first();

        return ['ok' => true, 'item' => [
            'name' => $variant->product->name ?? '',
            'variant' => $variant->color->name.' / '.$variant->size->code,
            'quantity' => $quantity,
            'price' => Rupiah::format($variant->price * $quantity),
            'image' => $image?->url(),
            'alt' => $image->alt ?? '',
        ]];
    }

    public function render(GetProductDetail $getProduct, GetRelatedProducts $getRelated): View
    {
        $product = $getProduct->handle($this->slug);

        // Size chart khusus produk menimpa size chart bawaan kategori.
        $sizeCharts = ($product->sizeCharts->isNotEmpty() ? $product->sizeCharts : $product->category->sizeCharts)
            ->sortBy('size.sort_order')
            ->values();
        $measurements = array_values(array_filter(
            SizeChart::MEASUREMENTS,
            fn (string $column): bool => $sizeCharts->contains(fn (SizeChart $row): bool => $row->{$column} !== null),
        ));

        return view('livewire.pages.product-show', [
            'product' => $product,
            'maxPerItem' => app(CartLimits::class)->maxPerItem(),
            'colors' => $product->availableColors(),
            'sizesByColor' => $product->variants
                ->sortBy('size.sort_order')
                ->groupBy('color_id'),
            'variantData' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'color' => $variant->color_id,
                'size' => $variant->size_id,
                'stock' => $variant->stock,
                'price' => Rupiah::format($variant->price),
                'compare' => $variant->compare_at_price !== null && $variant->compare_at_price > $variant->price
                    ? Rupiah::format($variant->compare_at_price)
                    : null,
            ])->values(),
            'sizeCharts' => $sizeCharts,
            'measurements' => $measurements,
            'related' => $getRelated->handle($product),
        ])->title($product->name)->layoutData([
            'description' => Str::limit($product->description, 155),
        ]);
    }
}
