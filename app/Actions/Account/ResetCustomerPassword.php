<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ResetCustomerPassword
{
    public const int MAX_PER_IP = 10;

    public const int DECAY_SECONDS = 600;

    /** Tidak langsung login: pelanggan masuk ulang dengan password baru. Sesi lain di perangkat lain diputus. */
    public function handle(string $token, string $email, #[\SensitiveParameter] string $password, string $ip): void
    {
        $key = 'password-reset-submit:'.$ip;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP)) {
            throw ValidationException::withMessages([
                'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $email = Str::lower(trim($email));
        if (User::query()->where('email', $email)->where('is_admin', true)->exists()) {
            throw ValidationException::withMessages(['email' => __('store.auth.reset_invalid')]);
        }

        $status = Password::broker()->reset(
            ['email' => $email, 'password' => $password, 'token' => $token],
            function (User $user, string $password): void {
                if ($user->isAdmin()) {
                    return;
                }

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                DB::table('sessions')->where('user_id', $user->id)->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('store.auth.reset_invalid')]);
        }
    }
}
