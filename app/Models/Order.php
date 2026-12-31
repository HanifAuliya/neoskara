<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Support\Orders\TrackingLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Pesanan. Semua angka uang dihitung server saat pesanan dibuat (PlaceOrder) dan tidak berubah lagi.
 *
 * @property int $id
 * @property string $number
 * @property int|null $user_id
 * @property string $email
 * @property string $phone
 * @property OrderStatus $status
 * @property int $subtotal_amount
 * @property int $shipping_amount
 * @property int $discount_amount
 * @property int $total_amount
 * @property int $weight_grams
 * @property array{label: string, recipient_name: string, phone: string, province: string, city: string, district: string, postal_code: string, street: string} $shipping_address
 * @property string $shipping_provider
 * @property string $courier_code
 * @property string $courier_name
 * @property string $courier_service
 * @property string $courier_service_name
 * @property string|null $courier_etd
 * @property string|null $tracking_courier
 * @property string|null $tracking_number
 * @property Carbon|null $stock_reserved_until
 * @property Carbon|null $paid_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $refunded_at
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EloquentCollection<int, OrderItem> $items
 * @property-read EloquentCollection<int, OrderStatusHistory> $histories
 * @property-read User|null $user
 */
class Order extends Model
{
    // Tidak ada yang fillable: semua kolom diisi PlaceOrder satu per satu dari data server.
    protected $guarded = ['*'];

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<OrderStatusHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesanan yang masih menahan stok tapi batas waktunya sudah lewat.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeReservationExpired(Builder $query): void
    {
        $query->where('status', OrderStatus::PendingPayment->value)
            ->whereNotNull('stock_reserved_until')
            ->where('stock_reserved_until', '<', now());
    }

    /**
     * Ubah status sesuai state machine dan catat riwayatnya. Hanya dipanggil OrderStatusService
     * (stok, resi, email) di dalam transaksinya; jangan dipanggil langsung dari tempat lain.
     */
    public function transitionTo(OrderStatus $next, string $actor, ?string $reason = null): void
    {
        $current = $this->status;
        if (! $current->canTransitionTo($next)) {
            throw new LogicException("Order {$this->number}: {$current->value} → {$next->value} tidak diizinkan.");
        }

        $this->status = $next;
        match ($next) {
            OrderStatus::Paid => $this->paid_at = now(),
            OrderStatus::Shipped => $this->shipped_at = now(),
            OrderStatus::Completed => $this->completed_at = now(),
            OrderStatus::Cancelled, OrderStatus::Expired => $this->cancelled_at = now(),
            OrderStatus::Refunded => $this->refunded_at = now(),
            default => null,
        };
        $this->save();

        $history = new OrderStatusHistory;
        $history->order_id = $this->id;
        $history->from_status = $current;
        $history->to_status = $next;
        $history->actor = $actor;
        $history->reason = $reason;
        $history->save();
    }

    public function trackingUrl(): ?string
    {
        return TrackingLink::url($this->tracking_courier, $this->tracking_number);
    }

    public function trackingCourierName(): string
    {
        return TrackingLink::courierName($this->tracking_courier);
    }

    /** Satu baris alamat untuk tampilan. */
    public function addressSummary(): string
    {
        $address = $this->shipping_address;

        return implode(', ', array_filter([$address['street'], $address['district'], $address['city'], $address['province'], $address['postal_code']]));
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => OrderStatus::class,
            'subtotal_amount' => 'integer',
            'shipping_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'weight_grams' => 'integer',
            'shipping_address' => 'array',
            'stock_reserved_until' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }
}
