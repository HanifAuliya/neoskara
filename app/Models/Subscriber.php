<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use Database\Factories\SubscriberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Daftar email promo. Hanya status `subscribed` yang boleh dikirimi kampanye.
 *
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property int|null $user_id
 * @property SubscriberSource $source
 * @property SubscriberStatus $status
 * @property Carbon|null $consent_at
 * @property string|null $consent_ip
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property string $unsubscribe_token
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Subscriber extends Model
{
    /** @use HasFactory<SubscriberFactory> */
    use HasFactory;

    protected $fillable = ['email', 'name', 'source', 'status', 'consent_at', 'consent_ip', 'confirmation_sent_at', 'confirmed_at', 'unsubscribed_at'];

    protected $hidden = ['unsubscribe_token'];

    protected static function booted(): void
    {
        static::creating(function (Subscriber $subscriber): void {
            $subscriber->email = Str::lower(trim($subscriber->email));
            $subscriber->unsubscribe_token ??= self::newToken();
        });
    }

    public static function newToken(): string
    {
        return Str::random(48);
    }

    public static function findByEmail(string $email): ?self
    {
        return self::query()->where('email', Str::lower(trim($email)))->first();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CampaignRecipient, $this> */
    public function campaignRecipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    /** @param  Builder<Subscriber>  $query */
    public function scopeSubscribed(Builder $query): void
    {
        $query->where('status', SubscriberStatus::Subscribed->value);
    }

    /** Tautan berhenti langganan sekali klik; tidak kedaluwarsa, tapi gugur kalau token diganti. */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['token' => $this->unsubscribe_token]);
    }

    public function confirmUrl(): string
    {
        return URL::temporarySignedRoute('newsletter.confirm', now()->addDays(7), ['token' => $this->unsubscribe_token]);
    }

    protected function casts(): array
    {
        return [
            'source' => SubscriberSource::class,
            'status' => SubscriberStatus::class,
            'consent_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
