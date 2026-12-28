<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengaturan situs (tema, teks, aturan toko) dengan draf & versi terbit, seperti halaman.
 *
 * @property int $id
 * @property string $key
 * @property array<array-key, mixed> $draft
 * @property array<array-key, mixed>|null $published
 * @property Carbon|null $published_at
 */
class SiteSetting extends Model
{
    public const array KEYS = ['theme', 'texts', 'store'];

    protected $fillable = ['key', 'draft', 'published', 'published_at'];

    public static function for(string $key): self
    {
        return self::query()->firstOrCreate(['key' => $key], ['draft' => [], 'published' => []]);
    }

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
