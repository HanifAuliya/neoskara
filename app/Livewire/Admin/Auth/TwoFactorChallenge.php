<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Auth;

use App\Actions\Admin\TwoFactor\CompleteTwoFactorLogin;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.admin-guest')]
class TwoFactorChallenge extends Component
{
    #[Validate('required|string|max:32')]
    public string $code = '';

    public bool $useRecoveryCode = false;

    public function mount(TwoFactorSession $twoFactorSession): void
    {
        if ($twoFactorSession->pendingUser() === null) {
            $this->redirectRoute('admin.login', navigate: false);
        }
    }

    public function toggleRecovery(): void
    {
        $this->useRecoveryCode = ! $this->useRecoveryCode;
        $this->reset('code');
        $this->resetValidation();
    }

    public function verify(CompleteTwoFactorLogin $complete): void
    {
        $this->validate();

        try {
            $complete->handle($this->code, (string) request()->ip());
        } finally {
            $this->reset('code');
        }

        $this->redirectIntended(route('admin.dashboard'), navigate: false);
    }

    public function render(): View
    {
        return view('livewire.admin.auth.two-factor-challenge')->title(__('admin.two_factor.challenge_title'));
    }
}
