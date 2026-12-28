<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\Passwordless\LoginWithCode;
use App\Actions\Account\Passwordless\LoginWithGoogle;
use App\Actions\Account\Passwordless\SendLoginCode;
use App\Actions\Admin\Pages\EnsureTermsPage;
use App\Http\Controllers\Account\GoogleCallbackController;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Halaman masuk utama: Google atau kode 6 angka lewat email. Akun baru dibuat otomatis. */
class SignIn extends Component
{
    public string $email = '';

    public string $code = '';

    /** Persetujuan promo harus dicentang sendiri oleh pembeli (UU PDP), jadi awalnya tidak dicentang. */
    public bool $marketingConsent = false;

    #[Locked]
    public ?string $sentTo = null;

    public function sendCode(SendLoginCode $sendLoginCode): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'marketingConsent' => ['boolean'],
        ], attributes: ['email' => __('store.auth.email')]);

        $sendLoginCode->handle($this->email, $this->marketingConsent, (string) request()->ip());

        $this->sentTo = mb_strtolower(trim($this->email));
        $this->code = '';
        $this->resetErrorBag();
    }

    public function resendCode(SendLoginCode $sendLoginCode): void
    {
        if ($this->sentTo === null) {
            return;
        }

        $this->resetErrorBag();
        $sendLoginCode->handle($this->sentTo, $this->marketingConsent, (string) request()->ip());
        $this->code = '';

        session()->flash('code_status', __('store.auth.code_resent'));
    }

    public function verifyCode(LoginWithCode $loginWithCode): void
    {
        if ($this->sentTo === null) {
            return;
        }

        $this->validate(['code' => ['required', 'string', 'max:12']], attributes: ['code' => __('store.auth.code_label')]);

        $loginWithCode->handle($this->sentTo, $this->code, (string) request()->ip());

        $this->redirectIntended(route('account'));
    }

    public function changeEmail(): void
    {
        $this->sentTo = null;
        $this->code = '';
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.account.sign-in', [
            'googleEnabled' => LoginWithGoogle::isConfigured(),
            'loginError' => session(GoogleCallbackController::ERROR_SESSION_KEY),
            'termsUrl' => route('pages.show', EnsureTermsPage::SLUG),
            'minutes' => (int) config('auth.login_code.expire_minutes'),
        ])->title(__('store.auth.signin_title'));
    }
}
