<?php

declare(strict_types=1);

namespace App\Actions\Account\Addresses;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

/** Kalau alamat utama dihapus, alamat terbaru yang tersisa jadi utama. */
final class DeleteAddress
{
    public function handle(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            Address::query()->where('user_id', $address->user_id)->lockForUpdate()->get();
            Address::query()->whereKey($address->id)->delete();

            $hasDefault = Address::query()->where('user_id', $address->user_id)->where('is_default', true)->exists();
            $newestId = Address::query()->where('user_id', $address->user_id)->max('id');
            if (! $hasDefault && $newestId !== null) {
                Address::query()->whereKey($newestId)->update(['is_default' => true]);
            }
        });
    }
}
