<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Auth;

use App\Actions\Admin\Auth\LoginAdmin;
use App\Enums\AdminLoginResult;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.admin-guest')]
class Login extends Component
{
    #[Validate('required|string|email|max:255')]
    public string $email = '';

    #[Validate('required|string|max:255')]
    public string $password = '';

    public function login(LoginAdmin $loginAdmin): void
    {
        $this->validate();

        $result = $loginAdmin->handle($this->email, $this->password, (string) request()->ip());
        $this->reset('password');

        if ($result === AdminLoginResult::TwoFactorRequired) {
            $this->redirectRoute('admin.two-factor.challenge', navigate: false);

            return;
        }

        // Belum memasang 2FA: middleware mengarahkan ke halaman pemasangan dulu.
        $this->redirectIntended(route('admin.dashboard'), navigate: false);
    }

    public function render(): View
    {
        return view('livewire.admin.auth.login')->title(__('admin.auth.title'));
    }
}
