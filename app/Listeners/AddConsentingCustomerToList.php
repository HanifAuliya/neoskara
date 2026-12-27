<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Newsletter\SubscribeCustomer;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/** Persetujuan promo saat daftar baru berlaku setelah email terverifikasi. */
final class AddConsentingCustomerToList
{
    public function __construct(private readonly SubscribeCustomer $subscribeCustomer) {}

    public function handle(Verified $event): void
    {
        $user = $event->user;

        if ($user instanceof User && $user->marketing_consent_at !== null && ! $user->isAdmin()) {
            $this->subscribeCustomer->handle($user);
        }
    }
}
