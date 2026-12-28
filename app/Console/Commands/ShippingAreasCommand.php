<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Shipping\ShippingProvider;
use App\Shipping\ShippingUnavailable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Untuk mengisi SHIPPING_ORIGIN_AREA_ID sekali: cari area ID gudang (Barabai) di penyedia ongkir. */
#[Signature('neoskara:shipping-areas {query : nama kecamatan, kota, atau kode pos}')]
#[Description('Cari ID wilayah di penyedia ongkir (untuk SHIPPING_ORIGIN_AREA_ID)')]
final class ShippingAreasCommand extends Command
{
    public function handle(ShippingProvider $provider): int
    {
        try {
            $areas = $provider->searchAreas((string) $this->argument('query'));
        } catch (ShippingUnavailable $exception) {
            $this->error('Penyedia ongkir tidak bisa dipakai: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($areas === []) {
            $this->warn('Tidak ada wilayah yang cocok.');

            return self::SUCCESS;
        }

        $this->table(['Area ID', 'Wilayah'], array_map(fn ($area): array => [$area->id, $area->label()], $areas));
        $this->line('Salin Area ID yang tepat ke SHIPPING_ORIGIN_AREA_ID di .env, lalu php artisan config:clear.');

        return self::SUCCESS;
    }
}
