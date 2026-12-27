<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HomeBlockSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu blok beranda (hero, kampanye, ...). Bentuk `content` per jenis ada di HomeBlockSchema.
 *
 * @property int $id
 * @property string $type
 * @property string|null $anchor
 * @property array<string, mixed> $settings
 * @property array<string, mixed> $content
 * @property bool $is_visible
 * @property int $sort_order
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
class HomeBlock extends Model
{
    protected $fillable = ['type', 'anchor', 'settings', 'content', 'is_visible', 'sort_order'];

    /**
     * @param  Builder<HomeBlock>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    /**
     * @param  Builder<HomeBlock>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Bentuk data yang dipakai view blok beranda.
     *
     * @return Block
     */
    public function toBlock(): array
    {
        return [
            'type' => $this->type,
            'anchor' => $this->anchor,
            'settings' => HomeBlockSchema::normalizeSettings($this->type, $this->settings),
            'content' => HomeBlockSchema::normalize($this->type, $this->content),
        ];
    }

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'content' => 'array',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
