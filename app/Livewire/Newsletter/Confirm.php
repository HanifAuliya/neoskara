<?php

declare(strict_types=1);

namespace App\Livewire\Newsletter;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman dari tautan konfirmasi. Konfirmasinya lewat tombol (POST ke URL bertanda tangan yang sama,
 * ConfirmSubscriptionController), bukan saat tautan dibuka: pemindai tautan di aplikasi email tidak
 * ikut mengonfirmasi tanpa sepengetahuan pemilik email.
 */
class Confirm extends Component
{
    #[Locked]
    public string $state = 'invalid';

    #[Locked]
    public string $actionUrl = '';

    public function mount(string $token): void
    {
        $subscriber = request()->hasValidSignature()
            ? Subscriber::query()->where('unsubscribe_token', $token)->first()
            : null;

        if ($subscriber === null || $subscriber->status === SubscriberStatus::Unsubscribed) {
            return;
        }

        $this->actionUrl = request()->fullUrl();
        $this->state = $subscriber->status === SubscriberStatus::Subscribed ? 'confirmed' : 'ask';
    }

    public function render(): View
    {
        return view('livewire.newsletter.confirm')->title(__('store.newsletter.confirm_title'));
    }
}
