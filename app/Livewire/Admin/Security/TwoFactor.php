<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Security;

use App\Actions\Admin\TwoFactor\ConfirmTwoFactorSetup;
use App\Actions\Admin\TwoFactor\RegenerateRecoveryCodes;
use App\Actions\Admin\TwoFactor\VerifyTwoFactorCode;
use App\Models\User;
use App\Support\TwoFactor\Totp;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pasang authenticator (wajib sebelum CMS bisa dipakai), lihat sisa kode cadangan, buat kode cadangan baru,
 * dan ganti HP. Rahasia baru hanya disimpan di sesi sampai kode pertamanya benar.
 */
#[Layout('layouts.admin')]
class TwoFactor extends Component
{
    public string $setupCode = '';

    public string $code = '';

    /** Ganti HP: sudah membuktikan punya authenticator lama / kode cadangan, sekarang memindai QR baru. */
    #[Locked]
    public bool $changing = false;

    /**
     * Kode cadangan polos, hanya ada di layar tepat setelah dibuat.
     *
     * @var list<string>
     */
    #[Locked]
    public array $recoveryCodes = [];

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function startChange(VerifyTwoFactorCode $verify): void
    {
        $this->validate(['code' => 'required|string|max:32']);

        try {
            $verify->handle($this->admin(), $this->code, (string) request()->ip());
        } finally {
            $this->reset('code');
        }

        app(TwoFactorSession::class)->forgetSetupSecret();
        $this->changing = true;
        $this->recoveryCodes = [];
    }

    public function cancelChange(): void
    {
        app(TwoFactorSession::class)->forgetSetupSecret();
        $this->changing = false;
        $this->reset('setupCode');
        $this->resetValidation();
    }

    public function confirm(ConfirmTwoFactorSetup $confirm): void
    {
        $this->validate(['setupCode' => 'required|string|max:16']);

        if ($this->admin()->hasTwoFactorEnabled() && ! $this->changing) {
            return;
        }

        try {
            $this->recoveryCodes = $confirm->handle($this->admin(), $this->setupCode, (string) request()->ip());
        } finally {
            $this->reset('setupCode');
        }

        $this->changing = false;
    }

    public function regenerate(VerifyTwoFactorCode $verify, RegenerateRecoveryCodes $regenerate): void
    {
        $this->validate(['code' => 'required|string|max:32']);

        try {
            $verify->handle($this->admin(), $this->code, (string) request()->ip());
        } finally {
            $this->reset('code');
        }

        $this->recoveryCodes = $regenerate->handle($this->admin());
    }

    public function hideCodes(): void
    {
        $this->recoveryCodes = [];
    }

    public function render(Totp $totp, TwoFactorSession $twoFactorSession): View
    {
        $admin = $this->admin();
        $setup = null;

        if ((! $admin->hasTwoFactorEnabled() || $this->changing) && $this->recoveryCodes === []) {
            $secret = $twoFactorSession->setupSecret();

            if ($secret === null) {
                $secret = $totp->generateSecret();
                $twoFactorSession->putSetupSecret($secret);
            }

            $url = $totp->otpauthUrl((string) config('app.name', 'Neoskara').' CMS', $admin->email, $secret);
            $setup = [
                'qr' => $totp->qrCodeSvg($url),
                'secret' => trim(chunk_split($secret, 4, ' ')),
            ];
        }

        return view('livewire.admin.security.two-factor', [
            'admin' => $admin,
            'setup' => $setup,
        ])->title(__('admin.two_factor.title'));
    }

    private function admin(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $user;
    }
}
