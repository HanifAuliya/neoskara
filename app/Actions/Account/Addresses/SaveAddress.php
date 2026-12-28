<?php

declare(strict_types=1);

namespace App\Actions\Account\Addresses;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Tambah atau ubah alamat. Selalu tepat satu alamat utama: alamat pertama otomatis utama,
 * dan menjadikan satu alamat utama melepas status utama alamat lain (dalam satu transaksi
 * dengan baris alamat milik akun ini dikunci).
 */
final class SaveAddress
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, ?Address $address, AddressData $data, bool $makeDefault): Address
    {
        if ($address !== null && $address->user_id !== $user->id) {
            throw new LogicException('Alamat milik akun lain.');
        }

        return DB::transaction(function () use ($user, $address, $data, $makeDefault): Address {
            $existing = Address::query()->where('user_id', $user->id)->lockForUpdate()->get();

            if ($address === null && $existing->count() >= Address::MAX_PER_USER) {
                throw ValidationException::withMessages([
                    'form.label' => __('store.address.limit_reached', ['max' => Address::MAX_PER_USER]),
                ]);
            }

            $address ??= new Address;
            $address->fill($data->toAttributes());
            $address->user_id = $user->id;
            $address->area_id = $data->areaId;

            $others = $existing->reject(fn (Address $other): bool => $other->id === $address->id);
            $hasOtherDefault = $others->contains(fn (Address $other): bool => $other->is_default);
            $address->is_default = $makeDefault || ! $hasOtherDefault;
            $address->save();

            if ($address->is_default) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->whereKeyNot($address->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            return $address;
        });
    }
}
