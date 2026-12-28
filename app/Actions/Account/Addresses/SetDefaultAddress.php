<?php

declare(strict_types=1);

namespace App\Actions\Account\Addresses;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

final class SetDefaultAddress
{
    public function handle(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            Address::query()->where('user_id', $address->user_id)->lockForUpdate()->get();
            Address::query()->where('user_id', $address->user_id)->update(['is_default' => false]);
            Address::query()->whereKey($address->id)->update(['is_default' => true]);
        });
    }
}
