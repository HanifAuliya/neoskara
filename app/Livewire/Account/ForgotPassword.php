<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\SendPasswordResetLink;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ForgotPassword extends Component
{
    #[Validate('required|string|email|max:255')]
    public string $email = '';

    public bool $sent = false;

    public function send(SendPasswordResetLink $sendLink): void
    {
        $this->validate();

        $sendLink->handle($this->email, (string) request()->ip());

        $this->sent = true;
        $this->reset('email');
    }

    public function render(): View
    {
        return view('livewire.account.forgot-password')->title(__('store.auth.forgot_title'));
    }
}
