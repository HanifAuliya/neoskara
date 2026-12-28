<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class LoginWithCode
{
    public const int DECAY_SECONDS = 600;

    public function __construct(private readonly LogInPasswordlessCustomer $logIn) {}

    public function handle(string $email, string $code, string $ip): User
    {
        $email = LoginCodeHasher::normalizeEmail($email);
        $code = preg_replace('/\D/', '', $code) ?? '';

        $ipKey = 'login-code-verify-ip:'.$ip;
        if (RateLimiter::tooManyAttempts($ipKey, (int) config('auth.login_code.verify_per_ip'))) {
            throw ValidationException::withMessages([
                'code' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($ipKey)]),
            ]);
        }
        RateLimiter::hit($ipKey, self::DECAY_SECONDS);

        // Percobaan yang salah harus tersimpan, jadi pengecualian dilempar di luar transaksi.
        $accepted = DB::transaction(function () use ($email, $code): ?LoginCode {
            $loginCode = LoginCode::query()
                ->where('email', $email)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($loginCode === null || ! $loginCode->isUsable()) {
                return null;
            }

            $loginCode->increment('attempts');

            if (strlen($code) !== 6 || ! hash_equals($loginCode->code_hash, LoginCodeHasher::hash($email, $code))) {
                return null;
            }

            $loginCode->forceFill(['consumed_at' => now()])->save();

            return $loginCode;
        });

        if ($accepted === null) {
            throw ValidationException::withMessages(['code' => __('store.auth.code_invalid')]);
        }

        $user = $this->logIn->handle(
            email: $email,
            googleId: null,
            marketingConsent: $accepted->marketing_consent,
            ip: $accepted->consent_ip ?? $ip,
        );

        if ($user === null) {
            throw ValidationException::withMessages(['code' => __('store.auth.code_invalid')]);
        }

        RateLimiter::clear('login-code-send:'.hash('sha256', $email));

        return $user;
    }
}
