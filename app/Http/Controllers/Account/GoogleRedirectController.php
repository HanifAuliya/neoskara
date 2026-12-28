<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Actions\Account\Passwordless\LoginWithGoogle;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * POST (bukan tautan biasa) supaya centang persetujuan promo ikut terkirim dan tidak bisa
 * dipasang lewat tautan dari luar.
 */
final class GoogleRedirectController extends Controller
{
    public const string CONSENT_SESSION_KEY = 'login.google_consent';

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(LoginWithGoogle::isConfigured(), 404);

        $request->session()->put(self::CONSENT_SESSION_KEY, $request->boolean('marketing_consent'));

        return Socialite::driver('google')->redirect();
    }
}
