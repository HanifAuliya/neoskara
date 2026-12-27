<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;

final class ConfirmSubscription
{
    /**
     * Tautan konfirmasi hanya berlaku untuk status pending: tautan lama tidak bisa
     * mendaftarkan ulang orang yang sudah berhenti langganan.
     */
    public function handle(Subscriber $subscriber): bool
    {
        if ($subscriber->status === SubscriberStatus::Subscribed) {
            return true;
        }

        if ($subscriber->status !== SubscriberStatus::Pending) {
            return false;
        }

        $subscriber->forceFill([
            'status' => SubscriberStatus::Subscribed,
            'consent_at' => now(),
            'confirmed_at' => now(),
            'unsubscribed_at' => null,
        ])->save();

        return true;
    }
}
