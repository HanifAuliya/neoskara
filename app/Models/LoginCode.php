<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * Kode masuk 6 angka lewat email. Hanya hash yang disimpan (lihat SendLoginCode::hash).
 *
 * @property int $id
 * @property string $email
 * @property string $code_hash
 * @property int $attempts
 * @property bool $marketing_consent
 * @property string|null $consent_ip
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon $created_at
 */
class LoginCode extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['email', 'code_hash', 'attempts', 'marketing_consent', 'consent_ip', 'expires_at', 'consumed_at'];

    protected $hidden = ['code_hash'];

    public function isUsable(): bool
    {
        return $this->consumed_at === null
            && $this->expires_at->isFuture()
            && $this->attempts < (int) config('auth.login_code.max_attempts');
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<', now()->subDay());
    }

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'marketing_consent' => 'boolean',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
