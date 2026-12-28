<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu kali "tambah ke keranjang", untuk dasbor analisis. Tanpa data pengunjung.
 *
 * @property int $id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property int $quantity
 * @property string $added_on tanggal WITA (Y-m-d), disimpan sebagai teks tanggal supaya cocok dengan GROUP BY/BETWEEN
 * @property Carbon $created_at
 */
class CartAddition extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['product_id', 'product_variant_id', 'quantity', 'added_on'];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
        ];
    }
}
