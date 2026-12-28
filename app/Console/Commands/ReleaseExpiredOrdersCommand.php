<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Checkout\ReleaseOrderStock;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Dijalankan scheduler tiap 5 menit (cron Hostinger yang sama, PLAN.md bagian 14).
 *
 * Tahap 6 wajib: sebelum menandai kedaluwarsa, cek status pesanan ke API Midtrans. Webhook bisa
 * terlambat; pesanan yang ternyata sudah dibayar harus jadi `paid`, bukan dikembalikan stoknya
 * (docs/payment-flow.md bagian 5). Di Tahap 5 belum ada pembayaran, jadi belum ada yang perlu dicek.
 */
#[Signature('neoskara:release-expired-orders')]
#[Description('Kembalikan stok pesanan yang tidak dibayar sampai batas waktu')]
final class ReleaseExpiredOrdersCommand extends Command
{
    public function handle(ReleaseOrderStock $release): int
    {
        $released = 0;
        Order::query()->reservationExpired()->orderBy('id')->chunkById(100, function ($orders) use ($release, &$released): void {
            foreach ($orders as $order) {
                if ($release->handle($order, OrderStatus::Expired, 'system', 'Batas waktu pembayaran lewat')) {
                    $released++;
                }
            }
        });

        $this->info("{$released} pesanan kedaluwarsa, stoknya dikembalikan.");

        return self::SUCCESS;
    }
}
