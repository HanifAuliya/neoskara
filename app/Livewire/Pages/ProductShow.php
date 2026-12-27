<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Catalog\GetProductDetail;
use App\Actions\Catalog\GetRelatedProducts;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman produk. Pilihan warna & ukuran diurus Alpine di sisi browser;
 * harga dan stok yang dipakai saat checkout nanti tetap dibaca ulang dari server.
 */
class ProductShow extends Component
{
    #[Locked]
    public string $slug;

    public function mount(string $product): void
    {
        $this->slug = $product;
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
