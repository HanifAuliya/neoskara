<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;

final class UnsubscribeSubscriber
{
    /** Idempoten. Persetujuan di akun yang terhubung ikut dicabut supaya keduanya selalu sama. */
    public function handle(Subscriber $subscriber): void
    {
        DB::transaction(function () use ($subscriber): void {
            if ($subscriber->status !== SubscriberStatus::Unsubscribed) {
                $subscriber->forceFill([
                    'status' => SubscriberStatus::Unsubscribed,
                    'unsubscribed_at' => now(),
                ])->save();
            }

            $subscriber->user()->update(['marketing_consent_at' => null, 'marketing_consent_ip' => null]);
        });
    }
}
