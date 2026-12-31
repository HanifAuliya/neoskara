<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Jejak audit setiap perubahan status pesanan. Hanya ditambah, tidak pernah diubah.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property string $actor
 * @property string|null $reason
 * @property Carbon $created_at
 */
class OrderStatusHistory extends Model
{
    public const null UPDATED_AT = null;

    protected $guarded = ['*'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** `system`, `customer`, `admin`, `midtrans`, ... (bagian sebelum titik dua di `actor`). */
    public function actorType(): string
    {
        return explode(':', $this->actor, 2)[0];
    }

    public function actorId(): ?int
    {
        $parts = explode(':', $this->actor, 2);

        return isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : null;
    }

    /**
     * Nama pelaku untuk CMS. `$adminNames` = id admin => nama (dimuat sekali per halaman).
     *
     * @param  array<int, string>  $adminNames
     */
    public function actorLabel(array $adminNames = []): string
    {
        return match ($this->actorType()) {
            'admin' => isset($adminNames[(int) $this->actorId()])
                ? __('admin.orders.actor.admin', ['name' => $adminNames[(int) $this->actorId()]])
                : __('admin.orders.actor.admin_deleted'),
            'customer' => __('admin.orders.actor.customer'),
            'midtrans' => __('admin.orders.actor.midtrans'),
            default => __('admin.orders.actor.system'),
        };
    }

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'created_at' => 'datetime',
        ];
    }
}
