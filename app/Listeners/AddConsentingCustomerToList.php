<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Newsletter\SubscribeNewCustomer;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/** Akun yang dibuat lewat /daftar baru masuk daftar email setelah emailnya terverifikasi. */
final class AddConsentingCustomerToList
{
    public function __construct(private readonly SubscribeNewCustomer $subscribeNewCustomer) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->subscribeNewCustomer->handle($event->user);
        }
    }
}
