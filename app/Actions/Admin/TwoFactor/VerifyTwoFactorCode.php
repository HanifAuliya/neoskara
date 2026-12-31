<?php

declare(strict_types=1);

namespace App\Actions\Admin\TwoFactor;

use App\Models\User;
use App\Support\TwoFactor\RecoveryCodes;
use App\Support\TwoFactor\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Cek kode 6 digit dari authenticator, atau kode cadangan sekali pakai. Dibatasi per akun dan per IP
 * supaya 1 juta kemungkinan kode tidak bisa ditebak beruntun.
 */
final class VerifyTwoFactorCode
{
    public const int MAX_ATTEMPTS_PER_ACCOUNT = 5;

    public const int MAX_ATTEMPTS_PER_IP = 20;

    public const int DECAY_SECONDS = 60;

    public function __construct(
        private readonly Totp $totp,
        private readonly RecoveryCodes $recoveryCodes,
    ) {}

    /**
     * @throws ValidationException dengan pesan pada kunci $field
     */
    public function handle(User $user, #[\SensitiveParameter] string $code, string $ip, string $field = 'code'): void
    {
        $accountKey = 'admin-2fa:'.$user->id;
        $ipKey = 'admin-2fa-ip:'.$ip;

        foreach ([$accountKey => self::MAX_ATTEMPTS_PER_ACCOUNT, $ipKey => self::MAX_ATTEMPTS_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    $field => __('admin.two_factor.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        if (! $this->accept($user, $code)) {
            RateLimiter::hit($accountKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([$field => __('admin.two_factor.invalid')]);
        }

        RateLimiter::clear($accountKey);
    }

    private function accept(User $user, string $code): bool
    {
        // Dikunci per baris supaya dua request bersamaan tidak bisa memakai kode/kode cadangan yang sama dua kali.
        return DB::transaction(function () use ($user, $code): bool {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $locked->hasTwoFactorEnabled()) {
                return false;
            }

            if ($this->recoveryCodes->looksLikeRecoveryCode($code)) {
                $remaining = $this->recoveryCodes->consume($locked->two_factor_recovery_codes ?? [], $code);

                if ($remaining === null) {
                    return false;
                }

                $locked->forceFill(['two_factor_recovery_codes' => $remaining])->save();
                $user->setRawAttributes($locked->getAttributes(), true);

                return true;
            }

            $step = $this->totp->verify((string) $locked->two_factor_secret, $code, $locked->two_factor_last_step);

            if ($step === null) {
                return false;
            }

            $locked->forceFill(['two_factor_last_step' => $step])->save();
            $user->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
