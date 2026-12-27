<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeviceType;
use Database\Factories\PageViewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu tampilan halaman toko. Tidak menyimpan IP, cookie, atau query string selain UTM.
 *
 * @property int $id
 * @property string $path
 * @property string|null $route_name
 * @property int|null $product_id
 * @property string $visitor_hash
 * @property string|null $referrer_host
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property DeviceType $device
 * @property int|null $user_id
 * @property string $viewed_on
 * @property Carbon $created_at
 */
class PageView extends Model
{
    /** @use HasFactory<PageViewFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'path', 'route_name', 'product_id', 'visitor_hash', 'referrer_host',
        'utm_source', 'utm_medium', 'utm_campaign', 'device', 'user_id', 'created_at',
    ];

    protected static function booted(): void
    {
        // viewed_on selalu diturunkan dari created_at (zona waktu aplikasi = WITA), jadi tidak bisa beda hari.
        static::creating(function (PageView $view): void {
            $view->created_at ??= now();
            $view->viewed_on = $view->created_at->toDateString();
        });
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'device' => DeviceType::class,
            'created_at' => 'datetime',
        ];
    }
}
