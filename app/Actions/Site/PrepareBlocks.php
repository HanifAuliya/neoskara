<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Actions\Catalog\GetLatestProducts;
use App\Actions\Catalog\SearchProducts;
use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data yang dibutuhkan view blok: hanya di-query kalau blok yang memakainya ada.
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 *
 * @phpstan-type BlockData array{categories: Collection<int, Category>, products: Collection<int, Product>, elementProducts: array<string, Collection<int, Product>>, lookbooks: array<string, ProductCollection|null>}
 */
final class PrepareBlocks
{
    /** Beranda menampilkan dua baris tiga produk (mockup Hanif). */
    private const int HOME_PRODUCT_LIMIT = 6;

    public function __construct(private readonly GetLatestProducts $latestProducts) {}

    /**
     * @param  list<Block>  $blocks
     * @param  bool  $editing  pratinjau CMS: blok tersembunyi tetap dikirim (ditampilkan redup)
     * @return array{blocks: list<Block>, data: BlockData, editing: bool}
     */
    public function handle(array $blocks, bool $editing = false): array
    {
        if (! $editing) {
            $blocks = array_values(array_filter($blocks, fn (array $block): bool => $block['visible']));
        }

        $types = array_column($blocks, 'type');
        $needsCategories = $this->usesCategoryLinks($blocks);

        return [
            'blocks' => $blocks,
            'editing' => $editing,
            'data' => [
                'categories' => $needsCategories ? Category::query()->topLevel()->ordered()->get() : new Collection,
                'products' => in_array('products', $types, true) ? $this->latestProducts->handle(self::HOME_PRODUCT_LIMIT) : new Collection,
                'elementProducts' => $this->elementProducts($blocks),
                'lookbooks' => $this->lookbooks($blocks),
            ],
        ];
    }

    /**
     * @param  list<Block>  $blocks
     */
    private function usesCategoryLinks(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if ($block['type'] !== 'footer_links') {
                continue;
            }
            /** @var list<array{links: list<array{kind: string}>}> $columns */
            $columns = $block['content']['columns'];
            foreach ($columns as $column) {
                if (in_array('categories', array_column($column['links'], 'kind'), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Produk untuk setiap elemen "daftar produk" di blok Bagian bebas, per id elemen.
     *
     * @param  list<Block>  $blocks
     * @return array<string, Collection<int, Product>>
     */
    private function elementProducts(array $blocks): array
    {
        $result = [];

        foreach ($blocks as $block) {
            if ($block['type'] !== 'section') {
                continue;
            }
            /** @var list<array{elements: list<array<string, mixed>>}> $columns */
            $columns = $block['content']['columns'];
            foreach ($columns as $column) {
                foreach ($column['elements'] as $element) {
                    if ($element['type'] !== 'products') {
                        continue;
                    }
                    $result[(string) $element['id']] = $this->products((string) $element['source'], (string) $element['ref'], (int) $element['limit']);
                }
            }
        }

        return $result;
    }

    /**
     * Koleksi untuk setiap blok lookbook (per id blok), dengan produk aktif berurutan sesuai koleksi.
     * null = slug tidak ditemukan atau koleksi belum rilis; blok lalu tidak menampilkan apa pun di toko.
     *
     * @param  list<Block>  $blocks
     * @return array<string, ProductCollection|null>
     */
    private function lookbooks(array $blocks): array
    {
        $result = [];

        foreach ($blocks as $block) {
            if ($block['type'] !== 'lookbook') {
                continue;
            }
            $result[$block['id']] = ProductCollection::query()
                ->released()
                ->where('slug', (string) $block['content']['collection'])
                ->with(['products' => fn ($query) => $query->active()->with(SearchProducts::CARD_RELATIONS)])
                ->first();
        }

        return $result;
    }

    /**
     * @return Collection<int, Product>
     */
    private function products(string $source, string $ref, int $limit): Collection
    {
        $limit = max(1, min(12, $limit));

        if ($source === 'latest' || $ref === '') {
            return $this->latestProducts->handle($limit);
        }

        return Product::query()
            ->active()
            ->with(SearchProducts::CARD_RELATIONS)
            ->when($source === 'category', fn (Builder $q) => $q->whereHas('category', fn (Builder $c) => $c->where('slug', $ref)->orWhereHas('parent', fn (Builder $p) => $p->where('slug', $ref))))
            ->when($source === 'collection', fn (Builder $q) => $q->whereHas('collections', fn (Builder $c) => $c->where('slug', $ref)->released()))
            ->latest('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
