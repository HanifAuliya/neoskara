<?php

declare(strict_types=1);

namespace App\Actions\Admin\TwoFactor;

use App\Models\User;
use App\Support\TwoFactor\RecoveryCodes;
use App\Support\TwoFactor\Totp;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan authenticator baru setelah admin membuktikan HP-nya sudah memindai QR (kode pertama benar).
 * Dipakai untuk aktivasi pertama dan untuk ganti HP; kode cadangan lama ikut diganti.
 */
final class ConfirmTwoFactorSetup
{
    public function __construct(
        private readonly Totp $totp,
        private readonly RecoveryCodes $recoveryCodes,
        private readonly TwoFactorSession $twoFactorSession,
    ) {}

    /**
     * @return list<string> kode cadangan polos, tampilkan sekali
     *
     * @throws ValidationException
     */
    public function handle(User $user, #[\SensitiveParameter] string $code, string $ip): array
    {
        $secret = $this->twoFactorSession->setupSecret();
        $key = 'admin-2fa-setup:'.$user->id.'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, VerifyTwoFactorCode::MAX_ATTEMPTS_PER_ACCOUNT)) {
            throw ValidationException::withMessages([
                'setupCode' => __('admin.two_factor.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $step = $secret === null ? null : $this->totp->verify($secret, $code);

        if ($step === null) {
            RateLimiter::hit($key, VerifyTwoFactorCode::DECAY_SECONDS);

            throw ValidationException::withMessages(['setupCode' => __('admin.two_factor.invalid')]);
        }

        RateLimiter::clear($key);
        $plain = $this->recoveryCodes->generate();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $this->recoveryCodes->hashAll($plain),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        $this->twoFactorSession->forgetSetupSecret();
        // Sesi lain milik admin ini (perangkat lain) tidak lagi lolos karena waktu aktivasinya berubah.
        $this->twoFactorSession->markPassed($user);

        return $plain;
    }
}
