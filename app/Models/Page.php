<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PageKind;
use App\Support\BlockSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Halaman yang disusun dari blok: beranda, halaman tambahan (/halaman/{slug}), header, dan footer.
 * Editor CMS hanya mengubah `draft`; pengunjung hanya melihat `published` (diisi saat "Terbitkan").
 *
 * @property int $id
 * @property PageKind $kind
 * @property string $slug
 * @property string $title
 * @property string|null $meta_description
 * @property array<int, mixed> $draft
 * @property array<int, mixed>|null $published
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
class Page extends Model
{
    public const string HOME_SLUG = 'beranda';

    public const string HEADER_SLUG = '_header';

    public const string FOOTER_SLUG = '_footer';

    /** Slug halaman tambahan: huruf kecil, angka, tanda hubung (tidak bisa bentrok dengan slug khusus di atas). */
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected $fillable = ['kind', 'slug', 'title', 'meta_description', 'draft', 'published', 'published_at'];

    public static function home(): self
    {
        return self::special(PageKind::Page, self::HOME_SLUG, 'Beranda');
    }

    public static function header(): self
    {
        return self::special(PageKind::Header, self::HEADER_SLUG, 'Header');
    }

    public static function footer(): self
    {
        return self::special(PageKind::Footer, self::FOOTER_SLUG, 'Footer');
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeCustom(Builder $query): void
    {
        $query->where('kind', PageKind::Page->value)->where('slug', '!=', self::HOME_SLUG);
    }

    public function isHome(): bool
    {
        return $this->slug === self::HOME_SLUG;
    }

    /** Beranda, header, dan footer tidak bisa dihapus atau diganti slug-nya. */
    public function isSpecial(): bool
    {
        return $this->isHome() || $this->kind !== PageKind::Page;
    }

    public function isPublished(): bool
    {
        return $this->published !== null;
    }

    /**
     * @return list<Block>
     */
    public function draftBlocks(): array
    {
        return BlockSchema::normalizeList($this->draft);
    }

    /**
     * @return list<Block>
     */
    public function publishedBlocks(): array
    {
        return BlockSchema::normalizeList($this->published ?? []);
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->published === null || $this->draft !== $this->published;
    }

    public function publicUrl(): ?string
    {
        return match (true) {
            $this->isHome() => route('home'),
            $this->kind === PageKind::Page => route('pages.show', $this->slug),
            default => null,
        };
    }

    /**
     * Baris khusus dibuat migration; dibuat ulang kosong kalau terhapus dari database supaya situs tetap jalan.
     */
    private static function special(PageKind $kind, string $slug, string $title): self
    {
        return self::query()->firstOrCreate(['slug' => $slug], ['kind' => $kind, 'title' => $title, 'draft' => [], 'published' => []]);
    }

    protected function casts(): array
    {
        return [
            'kind' => PageKind::class,
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
