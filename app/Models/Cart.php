<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Keranjang milik akun (user_id) atau tamu (session_token = sha256 token cookie).
 * Keranjang tidak menyimpan harga; harga selalu dibaca dari varian.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $session_token
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EloquentCollection<int, CartItem> $items
 * @property-read User|null $user
 */
class Cart extends Model
{
    protected $fillable = ['user_id', 'session_token', 'expires_at'];

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Keranjang tamu yang masa berlakunya sudah lewat.
     *
     * @param  Builder<Cart>  $query
     */
    public function scopeExpiredGuest(Builder $query): void
    {
        $query->whereNull('user_id')->whereNotNull('expires_at')->where('expires_at', '<', now());
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
