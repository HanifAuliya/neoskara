<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\ProductSort;

/**
 * Kriteria pencarian katalog. Dibuat lewat fromInput() karena isinya datang dari query string,
 * jadi semua nilai dibersihkan di sini dan Action tidak perlu percaya input browser.
 */
final readonly class ProductFilter
{
    public const int MAX_SEARCH_LENGTH = 80;

    /**
     * @param  list<int>  $categoryIds
     * @param  list<string>  $sizes  kode ukuran, mis. M, XL
     * @param  list<string>  $colors  slug warna
     */
    public function __construct(
        public array $categoryIds = [],
        public ?int $collectionId = null,
        public array $sizes = [],
        public array $colors = [],
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?string $search = null,
        public ProductSort $sort = ProductSort::Newest,
        public bool $inStock = false,
    ) {}

    /**
     * @param  list<int>  $categoryIds
     */
    public static function fromInput(
        array $categoryIds = [],
        ?int $collectionId = null,
        mixed $sizes = [],
        mixed $colors = [],
        mixed $minPrice = null,
        mixed $maxPrice = null,
        mixed $search = null,
        mixed $sort = null,
        bool $inStock = false,
    ): self {
        $min = self::price($minPrice);
        $max = self::price($maxPrice);

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $search = is_string($search) ? trim(mb_substr($search, 0, self::MAX_SEARCH_LENGTH)) : '';

        return new self(
            categoryIds: $categoryIds,
            collectionId: $collectionId,
            sizes: self::strings($sizes),
            colors: self::strings($colors),
            minPrice: $min,
            maxPrice: $max,
            search: $search === '' ? null : $search,
            sort: (is_string($sort) ? ProductSort::tryFrom($sort) : null) ?? ProductSort::Newest,
            inStock: $inStock,
        );
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $clean = array_filter(
            $values,
            static fn (mixed $value): bool => is_string($value) && $value !== '' && strlen($value) <= 40,
        );

        return array_values(array_unique(array_slice($clean, 0, 20)));
    }

    private static function price(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value) && strlen($value) <= 12) {
            return (int) $value;
        }

        return null;
    }
}
