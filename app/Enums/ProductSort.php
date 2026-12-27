<?php

declare(strict_types=1);

namespace App\Enums;

/** Urutan katalog; nilainya tampil di query string (?sort=harga-naik). */
enum ProductSort: string
{
    case Newest = 'terbaru';
    case PriceAsc = 'harga-naik';
    case PriceDesc = 'harga-turun';

    public function label(): string
    {
        return __('store.catalog.sort_options.'.$this->value);
    }
}
