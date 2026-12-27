<?php

declare(strict_types=1);

namespace App\Livewire\Newsletter;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman dari tautan "Berhenti langganan" di email: minta konfirmasi satu klik. Tombolnya POST ke
 * URL bertanda tangan yang sama, yang juga dipakai klien email untuk one-click unsubscribe (RFC 8058).
 */
class Unsubscribe extends Component
{
    #[Locked]
    public string $state = 'invalid';

    #[Locked]
    public string $email = '';

    #[Locked]
    public string $actionUrl = '';

    public function mount(string $token): void
    {
        $subscriber = request()->hasValidSignature()
            ? Subscriber::query()->where('unsubscribe_token', $token)->first()
            : null;

        if ($subscriber === null) {
            return;
        }

        $this->email = $subscriber->email;
        $this->actionUrl = request()->fullUrl();
        $this->state = $subscriber->status === SubscriberStatus::Unsubscribed ? 'done' : 'ask';
    }

    public function render(): View
    {
        return view('livewire.newsletter.unsubscribe')->title(__('store.newsletter.unsubscribe_title'));
    }
}
