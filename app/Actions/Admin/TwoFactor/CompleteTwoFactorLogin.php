<?php

declare(strict_types=1);

namespace App\Actions\Admin\TwoFactor;

use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Langkah kedua login admin: baru di sini admin benar-benar login. */
final class CompleteTwoFactorLogin
{
    public function __construct(
        private readonly TwoFactorSession $twoFactorSession,
        private readonly VerifyTwoFactorCode $verify,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(#[\SensitiveParameter] string $code, string $ip): void
    {
        $user = $this->twoFactorSession->pendingUser();

        if ($user === null) {
            $this->twoFactorSession->clearPending();

            throw ValidationException::withMessages(['code' => __('admin.two_factor.expired')]);
        }

        $this->verify->handle($user, $code, $ip);

        $this->twoFactorSession->clearPending();
        Auth::guard('web')->login($user);
        session()->regenerate();
        $this->twoFactorSession->markPassed($user);
    }
}
