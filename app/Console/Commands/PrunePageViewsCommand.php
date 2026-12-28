<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\CartAddition;
use App\Models\PageView;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Dijalankan scheduler setiap hari. Data kunjungan lebih tua dari masa simpan dihapus. */
#[Signature('neoskara:prune-page-views')]
#[Description('Hapus data kunjungan yang lebih tua dari masa simpan analitik')]
final class PrunePageViewsCommand extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) config('analytics.retention_days'));
        $cutoff = now()->subDays($days)->toDateString();

        $deleted = 0;
        // Dihapus bertahap supaya tabel besar tidak mengunci lama di hosting bersama.
        do {
            $ids = PageView::query()->where('viewed_on', '<', $cutoff)->limit(5000)->pluck('id');
            $deleted += $ids->isEmpty() ? 0 : PageView::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        // Hitungan tambah ke keranjang ikut masa simpan yang sama.
        $additions = 0;
        do {
            $ids = CartAddition::query()->where('added_on', '<', $cutoff)->limit(5000)->pluck('id');
            $additions += $ids->isEmpty() ? 0 : CartAddition::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        $this->info("{$deleted} data kunjungan dan {$additions} data tambah ke keranjang sebelum {$cutoff} dihapus.");

        return self::SUCCESS;
    }
}
