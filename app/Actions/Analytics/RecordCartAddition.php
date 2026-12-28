<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Models\CartAddition;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Hitungan "tambah ke keranjang" per produk untuk dasbor analisis. Hanya produk, varian, jumlah,
 * dan tanggal; tidak ada data pengunjung. Admin dan browser dengan DNT/GPC tidak dihitung,
 * sama seperti tampilan halaman.
 */
final class RecordCartAddition
{
    public function handle(ProductVariant $variant, int $quantity, Request $request): ?CartAddition
    {
        if (! config('analytics.enabled')) {
            return null;
        }

        $user = $request->user();
        if (($user instanceof User && $user->isAdmin())
            || $request->headers->get('DNT') === '1'
            || $request->headers->get('Sec-GPC') === '1') {
            return null;
        }

        return CartAddition::query()->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => max(1, min($quantity, 65535)),
            'added_on' => now()->toDateString(),
        ]);
    }
}
