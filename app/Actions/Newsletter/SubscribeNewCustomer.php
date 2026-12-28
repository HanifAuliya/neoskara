<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use App\Models\User;

/**
 * Akun pembeli baru otomatis masuk daftar email (keputusan Hanif 2026-12-28, PLAN.md bagian 17),
 * tapi hanya setelah emailnya terbukti miliknya. Alamat yang pernah berhenti berlangganan tidak
 * didaftarkan ulang diam-diam; pemiliknya bisa menyalakan lagi dari halaman akun.
 */
final class SubscribeNewCustomer
{
    public function __construct(private readonly SubscribeCustomer $subscribeCustomer) {}

    public function handle(User $user): ?Subscriber
    {
        if ($user->isAdmin() || $user->marketing_consent_at === null || ! $user->hasVerifiedEmail()) {
            return null;
        }

        $unsubscribed = Subscriber::query()
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('email', $user->email))
            ->where('status', SubscriberStatus::Unsubscribed)
            ->exists();

        if ($unsubscribed) {
            return null;
        }

        return $this->subscribeCustomer->handle($user);
    }
}
