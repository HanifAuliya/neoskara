<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Cart\MergeGuestCart;
use App\Models\User;
use App\Support\Cart\CartResolver;
use Illuminate\Auth\Events\Login;
use Throwable;

/** Keranjang tamu ikut pindah ke akun saat masuk atau setelah daftar. */
final class MergeGuestCartOnLogin
{
    public function __construct(
        private readonly CartResolver $carts,
        private readonly MergeGuestCart $merge,
    ) {}

    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || $user->isAdmin()) {
            return;
        }

        try {
            $guest = $this->carts->guestCart();
            if ($guest !== null) {
                $this->merge->handle($guest, $user);
            }
        } catch (Throwable $exception) {
            // Gagal menggabung keranjang tidak boleh menggagalkan login.
            report($exception);
        }

        $this->carts->forgetGuestCookie();
        $this->carts->flush();
    }
}
