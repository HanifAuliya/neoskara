<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Actions\Account\Passwordless\LoginWithGoogle;
use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

/** POST dengan token CSRF (bukan tautan biasa) supaya alur masuk tidak bisa dipicu dari situs lain. */
final class GoogleRedirectController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        abort_unless(LoginWithGoogle::isConfigured(), 404);

        return Socialite::driver('google')->redirect();
    }
}
