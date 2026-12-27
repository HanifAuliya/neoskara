<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DeviceType;
use App\Models\PageView;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Data kunjungan contoh untuk mencoba dasbor analisis di lokal. Tidak pernah jalan di production. */
#[Signature('neoskara:demo-analytics {--days=90 : Jumlah hari ke belakang} {--fresh : Hapus semua data kunjungan dulu}')]
#[Description('Buat data kunjungan contoh untuk dasbor analisis (lokal saja)')]
final class DemoAnalyticsCommand extends Command
{
    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah ini hanya untuk lokal; di production data analitik harus asli.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            PageView::query()->delete();
        }

        $days = max(1, min(400, (int) $this->option('days')));
        $products = Product::query()->pluck('slug', 'id')->all();
        $pages = ['/' => 'home', '/shop' => 'shop', '/halaman/tentang' => 'pages.show', '/daftar' => 'register', '/masuk' => 'login'];
        $referrers = [null, null, null, 'google.com', 'instagram.com', 'l.instagram.com', 'tiktok.com', 'facebook.com'];
        $campaigns = [['newsletter', 'email', '1-promo-akhir-tahun'], ['instagram', 'social', 'bio'], ['tiktok', 'video', 'drop-januari']];

        $rows = [];
        $total = 0;
        for ($day = $days - 1; $day >= 0; $day--) {
            $date = now()->subDays($day)->startOfDay();
            $visitors = random_int(15, 60) + (int) (($days - $day) / 3);

            for ($visitor = 0; $visitor < $visitors; $visitor++) {
                $hash = hash('sha256', $date->toDateString().'-demo-'.$visitor);
                $device = random_int(1, 10) <= 7 ? DeviceType::Mobile : (random_int(0, 1) === 1 ? DeviceType::Desktop : DeviceType::Tablet);
                $utm = random_int(1, 10) === 1 ? $campaigns[array_rand($campaigns)] : [null, null, null];
                // Hari ini hanya sampai jam sekarang, supaya grafik per jam tidak berisi kunjungan dari masa depan.
                $latest = $day === 0 ? max(1, (int) $date->diffInMinutes(now())) : 23 * 60 + 50;
                $time = $date->copy()->addMinutes(random_int(min(7 * 60, $latest), $latest));

                for ($view = 0, $views = random_int(1, 5); $view < $views; $view++) {
                    $productId = $products !== [] && random_int(1, 10) <= 4 ? array_rand($products) : null;
                    $path = $productId !== null ? '/produk/'.$products[$productId] : array_rand($pages);

                    $rows[] = [
                        'path' => $path,
                        'route_name' => $productId !== null ? 'products.show' : $pages[$path],
                        'product_id' => $productId,
                        'visitor_hash' => $hash,
                        'referrer_host' => $view === 0 ? $referrers[array_rand($referrers)] : null,
                        'utm_source' => $view === 0 ? $utm[0] : null,
                        'utm_medium' => $view === 0 ? $utm[1] : null,
                        'utm_campaign' => $view === 0 ? $utm[2] : null,
                        'device' => $device->value,
                        'user_id' => null,
                        'viewed_on' => $time->toDateString(),
                        'created_at' => $time->toDateTimeString(),
                    ];
                    $time = $time->copy()->addMinutes(random_int(1, 4));
                    if ($time->isFuture()) {
                        break;
                    }
                }
            }

            if (count($rows) >= 1000) {
                $total += $this->flush($rows);
            }
        }

        $total += $this->flush($rows);
        $this->info("{$total} tampilan halaman contoh dibuat untuk {$days} hari terakhir.");

        return self::SUCCESS;
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function flush(array &$rows): int
    {
        $count = count($rows);
        if ($count > 0) {
            DB::table('page_views')->insert($rows);
        }
        $rows = [];

        return $count;
    }
}
