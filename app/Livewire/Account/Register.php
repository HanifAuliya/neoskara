<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\RegisterCustomer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** Persetujuan email promo: wajib tidak dicentang secara bawaan (UU PDP). */
    public bool $marketingConsent = false;

    public function register(RegisterCustomer $registerCustomer): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'marketingConsent' => ['boolean'],
        ], attributes: [
            'name' => __('store.auth.name'),
            'email' => __('store.auth.email'),
            'password' => __('store.auth.password'),
        ]);

        $registerCustomer->handle(
            ['name' => $this->name, 'email' => $this->email, 'password' => $this->password],
            $this->marketingConsent,
            (string) request()->ip(),
        );

        $this->reset('password', 'password_confirmation');
        $this->redirectRoute('verification.notice');
    }

    public function render(): View
    {
        return view('livewire.account.register')->title(__('store.auth.register_title'));
    }
}
