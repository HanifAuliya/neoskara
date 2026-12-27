<?php

declare(strict_types=1);

namespace App\Livewire\Newsletter;

use App\Actions\Newsletter\SubscribeToNewsletter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

/** Form di blok newsletter. Selalu double opt-in: alamat baru aktif setelah tautan konfirmasi diklik. */
class SignupForm extends Component
{
    #[Locked]
    public string $inputId = 'newsletter-email';

    #[Validate('required|string|email|max:255')]
    public string $email = '';

    /** Kolom jebakan bot: tersembunyi dari manusia, kalau diisi permintaan diabaikan. */
    public string $website = '';

    public bool $sent = false;

    public function subscribe(SubscribeToNewsletter $subscribe): void
    {
        $this->email = trim($this->email);
        $this->validate(attributes: ['email' => __('store.newsletter.email')]);

        if ($this->website === '') {
            $subscribe->handle($this->email, null, (string) request()->ip());
        }

        $this->sent = true;
        $this->reset('email');
    }

    public function render(): View
    {
        return view('livewire.newsletter.signup-form');
    }
}
