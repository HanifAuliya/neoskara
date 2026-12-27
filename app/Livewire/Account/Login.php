<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\LoginCustomer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Login extends Component
{
    #[Validate('required|string|email|max:255')]
    public string $email = '';

    #[Validate('required|string|max:255')]
    public string $password = '';

    public bool $remember = false;

    public function login(LoginCustomer $loginCustomer): void
    {
        $this->validate();

        $loginCustomer->handle($this->email, $this->password, $this->remember, (string) request()->ip());

        $this->redirectIntended(route('account'));
    }

    public function render(): View
    {
        return view('livewire.account.login')->title(__('store.auth.login_title'));
    }
}
