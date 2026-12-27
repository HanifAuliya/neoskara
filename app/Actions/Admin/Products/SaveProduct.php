<?php

declare(strict_types=1);

namespace App\Actions\Admin\Products;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan produk beserta varian, urutan & data foto, koleksi, dan size chart dalam satu transaksi.
 * Data sudah divalidasi dan bertipe benar (uang = int rupiah) oleh ProductForm.
 *
 * @phpstan-type ProductAttributes array{category_id: int, name: string, slug: string, description: string, material: string|null, care_instructions: string|null, base_price: int, badge: string|null, is_active: bool, published_at: Carbon|null}
 * @phpstan-type VariantRow array{id: int|null, color_id: int, size_id: int, sku: string, price: int, compare_at_price: int|null, stock: int, weight_grams: int}
 * @phpstan-type ImageRow array{id: int, color_id: int|null, alt: string, focus: string}
 * @phpstan-type SizeChartRow array{size_id: int, chest_cm: int|null, waist_cm: int|null, length_cm: int|null, sleeve_cm: int|null}
 * @phpstan-type ProductData array{product: ProductAttributes, collection_ids: list<int>, variants: list<VariantRow>, images: list<ImageRow>, size_chart: list<SizeChartRow>}
 */
final class SaveProduct
{
    /**
     * @param  ProductData  $data
     */
    public function handle(?Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product ??= new Product;
            $product->fill($data['product'])->save();

            $product->collections()->sync($data['collection_ids']);

            $this->syncVariants($product, $data['variants']);
            $this->syncImages($product, $data['images']);
            $this->syncSizeChart($product, $data['size_chart']);

            return $product;
        });
    }

    /**
     * Varian yang dibuang di form di-soft delete (pesanan lama tetap bisa merujuknya).
     * Kombinasi warna × ukuran yang pernah dihapus dipulihkan, bukan dibuat ulang, karena unik per produk.
     *
     * @param  list<VariantRow>  $rows
     *
     * @throws ValidationException
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $existing = $product->variants()->withTrashed()->lockForUpdate()->get();
        $byId = $existing->keyBy('id');
        $byCombo = $existing->keyBy(fn (ProductVariant $variant): string => $variant->color_id.'-'.$variant->size_id);

        // Warna × ukuran varian lama selalu diambil dari database, bukan dari browser.
        foreach ($rows as $index => $row) {
            $current = $row['id'] !== null ? $byId->get($row['id']) : null;
            if ($current !== null) {
                $rows[$index]['color_id'] = $current->color_id;
                $rows[$index]['size_id'] = $current->size_id;
            } else {
                $rows[$index]['id'] = null;
            }
        }
        $combos = array_map(fn (array $row): string => $row['color_id'].'-'.$row['size_id'], $rows);
        if (count($combos) !== count(array_unique($combos))) {
            throw ValidationException::withMessages(['form.variants' => __('admin.products.variants.duplicate')]);
        }

        // Baris lama dicocokkan lewat id; baris baru lewat kombinasi warna × ukuran (bisa memulihkan varian terhapus).
        $targets = [];
        $used = [];
        foreach ($rows as $row) {
            $variant = $row['id'] !== null ? $byId->get($row['id']) : null;
            if ($variant === null || isset($used[$variant->id])) {
                $candidate = $byCombo->get($row['color_id'].'-'.$row['size_id']);
                $variant = $candidate !== null && ! isset($used[$candidate->id]) ? $candidate : new ProductVariant;
            }
            if ($variant->exists) {
                $used[$variant->id] = true;
            }
            $targets[] = [$variant, $row];
        }

        /** @var array<int, string> $targetSkuById sku baru untuk setiap varian lama yang dipertahankan */
        $targetSkuById = [];
        foreach ($targets as [$variant, $row]) {
            if ($variant->exists) {
                $targetSkuById[$variant->id] = $row['sku'];
            }
        }
        $incomingSkus = array_column($rows, 'sku');

        foreach ($existing as $variant) {
            // SKU unik di seluruh tabel (termasuk varian terhapus). SKU lama yang akan dipakai baris lain
            // dilepas dulu, supaya tukar SKU atau memakai ulang SKU varian yang dibuang tidak bentrok.
            if (in_array($variant->sku, $incomingSkus, true) && ($targetSkuById[$variant->id] ?? null) !== $variant->sku) {
                $variant->sku = Str::limit($variant->sku, 200, '').'~'.$variant->id.'~'.Str::lower(Str::random(6));
                $variant->save();
            }

            if (! array_key_exists($variant->id, $targetSkuById) && ! $variant->trashed()) {
                $variant->delete();
            }
        }

        foreach ($targets as [$variant, $row]) {
            // Warna × ukuran varian yang sudah ada tidak diubah (kunci unik per produk & dirujuk pesanan);
            // untuk kombinasi lain, admin menambah baris baru.
            if (! $variant->exists) {
                $variant->color_id = $row['color_id'];
                $variant->size_id = $row['size_id'];
            }
            $variant->fill([
                'sku' => $row['sku'],
                'price' => $row['price'],
                'compare_at_price' => $row['compare_at_price'],
                'stock' => $row['stock'],
                'weight_grams' => $row['weight_grams'],
            ]);
            $variant->product_id = $product->id;
            if ($variant->trashed()) {
                $variant->deleted_at = null;
            }
            $variant->save();
        }
    }

    /**
     * Urutan baris = urutan tampil. Foto milik produk lain diabaikan.
     *
     * @param  list<ImageRow>  $rows
     */
    private function syncImages(Product $product, array $rows): void
    {
        foreach ($rows as $index => $row) {
            $product->images()->whereKey($row['id'])->update([
                'color_id' => $row['color_id'],
                'alt' => $row['alt'],
                'focus' => $row['focus'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Baris tanpa satu pun ukuran tidak disimpan; tabel kosong berarti produk memakai size chart kategori.
     *
     * @param  list<SizeChartRow>  $rows
     */
    private function syncSizeChart(Product $product, array $rows): void
    {
        $product->sizeCharts()->delete();

        foreach ($rows as $row) {
            $measurements = array_intersect_key($row, array_flip(SizeChart::MEASUREMENTS));
            if (array_filter($measurements, fn (?int $value): bool => $value !== null) === []) {
                continue;
            }

            $product->sizeCharts()->create(['size_id' => $row['size_id'], ...$measurements]);
        }
    }
}
