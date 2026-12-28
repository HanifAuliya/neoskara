<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Dijalankan scheduler setiap hari. Keranjang akun tidak pernah dihapus di sini. */
#[Signature('neoskara:prune-carts')]
#[Description('Hapus keranjang tamu yang sudah kedaluwarsa')]
final class PruneCartsCommand extends Command
{
    public function handle(): int
    {
        $deleted = 0;
        // Bertahap supaya tidak mengunci tabel lama di hosting bersama; cart_items ikut terhapus (cascade).
        do {
            $ids = Cart::query()->expiredGuest()->limit(1000)->pluck('id');
            $deleted += $ids->isEmpty() ? 0 : Cart::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        $this->info("{$deleted} keranjang tamu kedaluwarsa dihapus.");

        return self::SUCCESS;
    }
}
