<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Product;

/**
 * Status tampil produk di toko, diturunkan dari is_active, published_at, dan deleted_at.
 * Dipakai untuk label dan filter di CMS admin.
 */
enum ProductStatus: string
{
    case Active = 'aktif';
    case Scheduled = 'terjadwal';
    case Inactive = 'nonaktif';
    case Trashed = 'terhapus';

    public static function of(Product $product): self
    {
        return match (true) {
            $product->trashed() => self::Trashed,
            ! $product->is_active => self::Inactive,
            $product->published_at === null || $product->published_at->isFuture() => self::Scheduled,
            default => self::Active,
        };
    }

    public function label(): string
    {
        return __('admin.products.status.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'accent',
            self::Scheduled => 'outline',
            self::Inactive, self::Trashed => 'dark',
        };
    }
}
