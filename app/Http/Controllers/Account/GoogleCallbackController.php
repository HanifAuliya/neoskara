<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Actions\Account\Passwordless\LoginWithGoogle;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

final class GoogleCallbackController extends Controller
{
    public const string ERROR_SESSION_KEY = 'login_error';

    public function __invoke(Request $request, LoginWithGoogle $loginWithGoogle): RedirectResponse
    {
        abort_unless(LoginWithGoogle::isConfigured(), 404);

        $consent = (bool) $request->session()->pull(GoogleRedirectController::CONSENT_SESSION_KEY, false);

        try {
            // Tanpa stateless(): Socialite mencocokkan parameter state dengan sesi (cegah CSRF login).
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::info('Masuk dengan Google dibatalkan atau gagal.', ['exception' => $e::class]);

            return $this->failed(__('store.auth.google_failed'));
        }

        try {
            $loginWithGoogle->handle($googleUser, $consent, (string) $request->ip());
        } catch (ValidationException $e) {
            return $this->failed((string) collect($e->errors())->flatten()->first());
        }

        return redirect()->intended(route('account'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with(self::ERROR_SESSION_KEY, $message);
    }
}
