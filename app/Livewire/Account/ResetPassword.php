<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\ResetCustomerPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $email = request()->query('email');
        $this->email = is_string($email) ? $email : '';
    }

    public function resetPassword(ResetCustomerPassword $resetPassword): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], attributes: [
            'email' => __('store.auth.email'),
            'password' => __('store.auth.password'),
        ]);

        $resetPassword->handle($this->token, $this->email, $this->password, (string) request()->ip());

        session()->flash('status', __('store.auth.reset_done'));
        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.account.reset-password')->title(__('store.auth.reset_title'));
    }
}
