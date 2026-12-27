<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

final class VerifyEmailController extends Controller
{
    /** EmailVerificationRequest mencocokkan id & hash dengan akun yang sedang login; event Verified dipicu fulfill(). */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()?->hasVerifiedEmail()) {
            $request->fulfill();
        }

        return redirect()->route('account')->with('notice', __('store.auth.verified'));
    }
}
