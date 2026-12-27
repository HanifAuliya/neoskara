<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Forms;

use App\Actions\Admin\Products\SaveProduct;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\SizeChart;
use App\Support\ImageFocus;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * State dan validasi form produk. Input dari browser datang sebagai string;
 * `toData()` mengubahnya ke tipe yang benar (uang = int rupiah) untuk SaveProduct.
 *
 * @phpstan-import-type ProductData from SaveProduct
 */
class ProductForm extends Form
{
    /** Batas wajar harga satu varian (Rp100 juta), mencegah salah ketik nol berlebih. */
    public const int MAX_PRICE = 100_000_000;

    public const string DATETIME_FORMAT = 'Y-m-d\TH:i';

    public ?Product $product = null;

    public int|string|null $category_id = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $material = '';

    public string $care_instructions = '';

    public string $badge = '';

    public int|string|null $base_price = null;

    public bool $is_active = false;

    public string $published_at = '';

    /** @var array<int, int|string> */
    public array $collection_ids = [];

    /** @var array<int, array{id: int|null, color_id: int|string|null, size_id: int|string|null, sku: string, price: int|string|null, compare_at_price: int|string|null, stock: int|string|null, weight_grams: int|string|null}> */
    public array $variants = [];

    /** @var array<int, array{id: int, color_id: int|string|null, alt: string, focus: string, url: string}> */
    public array $images = [];

    public bool $custom_size_chart = false;

    /** @var array<int, array{size_id: int, code: string, chest_cm: int|string|null, waist_cm: int|string|null, length_cm: int|string|null, sleeve_cm: int|string|null}> */
    public array $size_chart = [];

    public function setProduct(?Product $product): void
    {
        $this->product = $product;
        $sizes = Size::query()->ordered()->get();

        if ($product === null) {
            $this->size_chart = $sizes->map(fn (Size $size): array => $this->emptySizeRow($size))->values()->all();

            return;
        }

        $product->loadMissing(['variants', 'images', 'collections', 'sizeCharts']);

        $this->category_id = $product->category_id;
        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->description = $product->description;
        $this->material = (string) $product->material;
        $this->care_instructions = (string) $product->care_instructions;
        $this->badge = (string) $product->badge;
        $this->base_price = $product->base_price;
        $this->is_active = $product->is_active;
        $this->published_at = $product->published_at?->format(self::DATETIME_FORMAT) ?? '';
        $this->collection_ids = $product->collections->modelKeys();

        $this->variants = $product->variants
            ->sortBy([['color_id', 'asc'], ['size_id', 'asc']])
            ->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'color_id' => $variant->color_id,
                'size_id' => $variant->size_id,
                'sku' => $variant->sku,
                'price' => $variant->price,
                'compare_at_price' => $variant->compare_at_price,
                'stock' => $variant->stock,
                'weight_grams' => $variant->weight_grams,
            ])->values()->all();

        $this->images = $product->images
            ->map(fn (ProductImage $image): array => $this->imageRow($image))
            ->values()->all();

        $charts = $product->sizeCharts->keyBy('size_id');
        $this->custom_size_chart = $charts->isNotEmpty();
        $this->size_chart = $sizes->map(function (Size $size) use ($charts): array {
            $row = $this->emptySizeRow($size);
            $chart = $charts->get($size->id);
            if ($chart instanceof SizeChart) {
                foreach (SizeChart::MEASUREMENTS as $column) {
                    $row[$column] = $chart->{$column};
                }
            }

            return $row;
        })->values()->all();
    }

    /**
     * @return array{id: int, color_id: int|null, alt: string, focus: string, url: string}
     */
    public function imageRow(ProductImage $image): array
    {
        return [
            'id' => $image->id,
            'color_id' => $image->color_id,
            'alt' => $image->alt,
            'focus' => ImageFocus::toCss($image->focus),
            'url' => $image->url(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $money = ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE];

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($this->product?->id),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'material' => ['nullable', 'string', 'max:2000'],
            'care_instructions' => ['nullable', 'string', 'max:2000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'base_price' => $money,
            'is_active' => ['boolean'],
            'published_at' => ['nullable', 'date_format:'.self::DATETIME_FORMAT],
            'collection_ids' => ['array'],
            'collection_ids.*' => ['integer', Rule::exists('collections', 'id')],

            'variants' => ['array', 'max:200', $this->distinctCombos()],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color_id' => ['required', 'integer', Rule::exists('colors', 'id')],
            'variants.*.size_id' => ['required', 'integer', Rule::exists('sizes', 'id')],
            'variants.*.sku' => [
                'required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct:ignore_case',
                // SKU varian produk ini boleh dipakai ulang/ditukar; SaveProduct mengurus urutannya.
                Rule::unique('product_variants', 'sku')->where(fn ($query) => $query->where('product_id', '!=', $this->product->id ?? 0)),
            ],
            'variants.*.price' => $money,
            'variants.*.compare_at_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE, $this->compareAtAbovePrice()],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.weight_grams' => ['required', 'integer', 'min:0', 'max:100000'],

            'images' => ['array'],
            'images.*.id' => ['required', 'integer'],
            'images.*.color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')],
            'images.*.alt' => ['required', 'string', 'max:255'],
            'images.*.focus' => ['required', 'string', 'regex:'.ImageFocus::PATTERN],

            'custom_size_chart' => ['boolean'],
            'size_chart' => ['array'],
            'size_chart.*.size_id' => ['required', 'integer', Rule::exists('sizes', 'id')],
            ...collect(SizeChart::MEASUREMENTS)
                ->mapWithKeys(fn (string $column): array => ["size_chart.*.{$column}" => ['nullable', 'integer', 'min:1', 'max:500']])
                ->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'category_id' => __('admin.products.fields.category'),
            'name' => __('admin.products.fields.name'),
            'slug' => __('admin.fields.slug'),
            'description' => __('admin.products.fields.description'),
            'material' => __('admin.products.fields.material'),
            'care_instructions' => __('admin.products.fields.care'),
            'badge' => __('admin.products.fields.badge'),
            'base_price' => __('admin.products.fields.base_price'),
            'published_at' => __('admin.products.fields.published_at'),
            'variants.*.color_id' => __('admin.products.variants.color'),
            'variants.*.size_id' => __('admin.products.variants.size'),
            'variants.*.sku' => __('admin.products.variants.sku'),
            'variants.*.price' => __('admin.products.variants.price'),
            'variants.*.compare_at_price' => __('admin.products.variants.compare_at'),
            'variants.*.stock' => __('admin.products.variants.stock'),
            'variants.*.weight_grams' => __('admin.products.variants.weight'),
            'images.*.alt' => __('admin.images.alt'),
            'images.*.focus' => __('admin.images.focus'),
            ...collect(SizeChart::MEASUREMENTS)
                ->mapWithKeys(fn (string $column): array => ["size_chart.*.{$column}" => __('store.product.measurements.'.$column)])
                ->all(),
        ];
    }

    public function fillSlugFromName(): void
    {
        if ($this->product === null || $this->slug === '') {
            $this->slug = Str::slug($this->name);
        }
    }

    public function store(SaveProduct $saveProduct): Product
    {
        $this->validate();

        $product = $saveProduct->handle($this->product, $this->toData());
        $this->setProduct($product->fresh());

        return $product;
    }

    /**
     * @return ProductData
     */
    public function toData(): array
    {
        $nullableInt = fn (mixed $value): ?int => $value === null || $value === '' ? null : (int) $value;
        $nullableText = fn (string $value): ?string => trim($value) === '' ? null : trim($value);

        return [
            'product' => [
                'category_id' => (int) $this->category_id,
                'name' => trim($this->name),
                'slug' => $this->slug,
                'description' => trim($this->description),
                'material' => $nullableText($this->material),
                'care_instructions' => $nullableText($this->care_instructions),
                'base_price' => (int) $this->base_price,
                'badge' => $nullableText($this->badge),
                'is_active' => $this->is_active,
                'published_at' => $this->published_at === ''
                    ? ($this->is_active ? now() : null)
                    : Carbon::createFromFormat(self::DATETIME_FORMAT, $this->published_at),
            ],
            'collection_ids' => array_values(array_map(intval(...), $this->collection_ids)),
            'variants' => array_map(fn (array $row): array => [
                'id' => $nullableInt($row['id']),
                'color_id' => (int) $row['color_id'],
                'size_id' => (int) $row['size_id'],
                'sku' => Str::upper(trim($row['sku'])),
                'price' => (int) $row['price'],
                'compare_at_price' => $nullableInt($row['compare_at_price']),
                'stock' => (int) $row['stock'],
                'weight_grams' => (int) $row['weight_grams'],
            ], array_values($this->variants)),
            'images' => array_map(fn (array $row): array => [
                'id' => (int) $row['id'],
                'color_id' => $nullableInt($row['color_id']),
                'alt' => trim($row['alt']),
                'focus' => ImageFocus::toCss($row['focus']),
            ], array_values($this->images)),
            'size_chart' => ! $this->custom_size_chart ? [] : array_map(fn (array $row): array => [
                'size_id' => (int) $row['size_id'],
                'chest_cm' => $nullableInt($row['chest_cm']),
                'waist_cm' => $nullableInt($row['waist_cm']),
                'length_cm' => $nullableInt($row['length_cm']),
                'sleeve_cm' => $nullableInt($row['sleeve_cm']),
            ], array_values($this->size_chart)),
        ];
    }

    /**
     * @return array{size_id: int, code: string, chest_cm: null, waist_cm: null, length_cm: null, sleeve_cm: null}
     */
    private function emptySizeRow(Size $size): array
    {
        return ['size_id' => $size->id, 'code' => $size->code, 'chest_cm' => null, 'waist_cm' => null, 'length_cm' => null, 'sleeve_cm' => null];
    }

    private function distinctCombos(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $combos = collect(is_array($value) ? $value : [])
                ->map(fn (mixed $row): string => is_array($row) ? ($row['color_id'] ?? '').'-'.($row['size_id'] ?? '') : '');

            if ($combos->duplicates()->isNotEmpty()) {
                $fail(__('admin.products.variants.duplicate'));
            }
        };
    }

    /** Harga coret harus lebih tinggi dari harga jual, kalau diisi. */
    private function compareAtAbovePrice(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $index = (int) Str::between($attribute, 'variants.', '.compare_at_price');
            $price = $this->variants[$index]['price'] ?? null;

            if (is_numeric($value) && is_numeric($price) && (int) $value <= (int) $price) {
                $fail(__('admin.products.variants.compare_at_too_low'));
            }
        };
    }
}
