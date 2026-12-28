<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Alamat tersimpan pembeli. Provinsi/kota/kecamatan/kode pos diisi dari wilayah yang dipilih
 * lewat API ongkir (`area_id`); alamat lama tanpa `area_id` tetap bisa dipakai (ongkir pakai kode pos).
 *
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $recipient_name
 * @property string $phone
 * @property string $province
 * @property string $city
 * @property string $district
 * @property string $postal_code
 * @property string $street
 * @property string|null $area_id
 * @property bool $is_default
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Address extends Model
{
    public const int MAX_PER_USER = 10;

    // user_id, area_id, dan is_default sengaja tidak fillable: diatur Action, bukan dari form.
    protected $fillable = ['label', 'recipient_name', 'phone', 'province', 'city', 'district', 'postal_code', 'street'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Satu baris ringkas untuk daftar alamat. */
    public function summary(): string
    {
        return implode(', ', array_filter([$this->street, $this->district, $this->city, $this->province, $this->postal_code]));
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_default' => 'boolean',
        ];
    }
}
