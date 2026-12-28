<?php

declare(strict_types=1);

use App\Actions\Account\Addresses\AddressData;
use App\Actions\Account\Addresses\SaveAddress;
use App\Livewire\Account\Addresses;
use App\Models\Address;
use App\Models\PageView;
use App\Models\User;
use App\Rules\IndonesianPhone;
use App\Shipping\ShippingProvider;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** @return array<string, string> */
function addressInput(array $overrides = []): array
{
    return [
        'label' => 'Rumah',
        'recipient_name' => 'Siti Aminah',
        'phone' => '0812-3456-7890',
        'province' => 'Kalimantan Selatan',
        'city' => 'Hulu Sungai Tengah',
        'district' => 'Barabai',
        'postal_code' => '71311',
        'street' => 'Jl. Murakata No. 12, RT 03',
        ...$overrides,
    ];
}

function saveAddress(User $user, array $overrides = [], bool $default = false, ?Address $address = null): Address
{
    return app(SaveAddress::class)->handle($user, $address, AddressData::fromArray(addressInput($overrides)), $default);
}

/** Isi form seperti pembeli: ketik isian, cari wilayah, pilih dari daftar (wilayah tiruan Barabai). */
function fillAddressForm(Testable $component, array $overrides = []): Testable
{
    foreach (addressInput($overrides) as $field => $value) {
        if (in_array($field, ['province', 'city', 'district', 'postal_code'], true)) {
            continue;
        }
        $component->set('form.'.$field, $value);
    }

    return $component->set('form.area_query', 'Barabai')->call('chooseArea', 'FAKE-71311');
}

it('shows the address page only to signed-in, verified customers', function (): void {
    $this->get(route('account.addresses'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create())->get(route('account.addresses'))->assertRedirect(route('verification.notice'));

    $this->actingAs(User::factory()->create())->get(route('account.addresses'))->assertOk()
        ->assertSee(__('store.address.title'))
        ->assertSee(__('store.address.empty'));
});

it('adds an address, normalizing the phone number, and makes the first one the default', function (): void {
    $user = User::factory()->create();

    fillAddressForm(Livewire::actingAs($user)->test(Addresses::class)->call('create'), ['phone' => '+62 812 3456 7890'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false)
        ->assertSee('Siti Aminah');

    $address = Address::query()->sole();
    expect($address->user_id)->toBe($user->id)
        ->and($address->phone)->toBe('081234567890')
        ->and($address->is_default)->toBeTrue()
        ->and($address->area_id)->toBe('FAKE-71311')
        ->and($address->district)->toBe('Barabai')
        ->and($address->postal_code)->toBe('71311');
});

it('validates Indonesian phone numbers and the street', function (string $field, string $value): void {
    fillAddressForm(Livewire::actingAs(User::factory()->create())->test(Addresses::class)->call('create'), [$field => $value])
        ->call('save')
        ->assertHasErrors('form.'.$field);

    expect(Address::query()->count())->toBe(0);
})->with([
    'landline' => ['phone', '0511 123456'],
    'too short' => ['phone', '08123'],
    'foreign' => ['phone', '+1 415 555 0100'],
    'letters' => ['phone', '0812abcd5678'],
    'missing street' => ['street', ''],
]);

it('accepts common phone formats', function (string $phone): void {
    expect(IndonesianPhone::normalize($phone))->toBe('081234567890');
    expect(validator(['p' => $phone], ['p' => [new IndonesianPhone]])->passes())->toBeTrue();
})->with(['081234567890', '0812-3456-7890', '+6281234567890', '6281234567890', '(0812) 3456 7890']);

it('keeps exactly one default address', function (): void {
    $user = User::factory()->create();
    $home = saveAddress($user);
    $office = saveAddress($user, ['label' => 'Kantor']);
    expect($home->fresh()->is_default)->toBeTrue()->and($office->fresh()->is_default)->toBeFalse();

    $kos = saveAddress($user, ['label' => 'Kos'], default: true);
    expect(Address::query()->where('is_default', true)->pluck('id')->all())->toBe([$kos->id]);

    Livewire::actingAs($user)->test(Addresses::class)->call('makeDefault', $office->id)->assertSee(__('store.address.default_set'));
    expect(Address::query()->where('is_default', true)->pluck('id')->all())->toBe([$office->id]);

    // Membuka centang "utama" di alamat utama tidak membuat akun tanpa alamat utama.
    saveAddress($user, ['label' => 'Kantor baru'], default: false, address: $office->fresh());
    expect(Address::query()->where('is_default', true)->pluck('id')->all())->toBe([$office->id]);

    // Alamat utama dihapus: alamat terbaru yang tersisa jadi utama.
    Livewire::actingAs($user)->test(Addresses::class)->call('delete', $office->id);
    expect(Address::query()->where('is_default', true)->pluck('id')->all())->toBe([$kos->id])
        ->and(Address::query()->count())->toBe(2);
});

it('edits an address', function (): void {
    $user = User::factory()->create();
    $address = saveAddress($user);

    // Alamat lama tanpa wilayah dari API: harus memilih wilayah dulu sebelum disimpan.
    $component = Livewire::actingAs($user)->test(Addresses::class)
        ->call('edit', $address->id)
        ->assertSet('form.recipient_name', 'Siti Aminah')
        ->set('form.recipient_name', 'Budi')
        ->call('save')
        ->assertHasErrors('form.area_id');

    $component->set('form.area_query', 'Barabai')->call('chooseArea', 'FAKE-71311')->call('save')->assertHasNoErrors();
    expect($address->fresh()->recipient_name)->toBe('Budi')->and($address->fresh()->area_id)->toBe('FAKE-71311');

    // Sudah punya wilayah: ubah isian lain tanpa memilih ulang.
    Livewire::actingAs($user)->test(Addresses::class)
        ->call('edit', $address->id)
        ->set('form.label', 'Rumah Ibu')
        ->call('save')
        ->assertHasNoErrors();

    expect($address->fresh()->label)->toBe('Rumah Ibu')->and(Address::query()->count())->toBe(1);
});

it('limits the number of addresses per customer', function (): void {
    $user = User::factory()->create();
    foreach (range(1, Address::MAX_PER_USER) as $i) {
        saveAddress($user, ['label' => "Alamat {$i}"]);
    }

    expect(fn () => saveAddress($user, ['label' => 'Satu lagi']))->toThrow(ValidationException::class);

    Livewire::actingAs($user)->test(Addresses::class)
        ->call('create')
        ->assertSet('showForm', false)
        ->assertSee(__('store.address.limit_reached', ['max' => Address::MAX_PER_USER]));

    expect(Address::query()->count())->toBe(Address::MAX_PER_USER);
});

it('never lets a customer read or change another customer\'s address', function (string $method): void {
    $owner = User::factory()->create();
    $address = saveAddress($owner);
    $intruder = User::factory()->create();

    Livewire::actingAs($intruder)->test(Addresses::class)->call($method, $address->id)->assertNotFound();

    expect($address->fresh())
        ->not->toBeNull()
        ->recipient_name->toBe('Siti Aminah')
        ->is_default->toBeTrue();
    expect($intruder->can('update', $address))->toBeFalse()->and($owner->can('update', $address))->toBeTrue();
})->with(['edit', 'makeDefault', 'delete']);

it('cannot save over another customer\'s address through a tampered editing id', function (): void {
    $address = saveAddress(User::factory()->create());

    // editingId terkunci (#[Locked]); browser tidak bisa mengubahnya.
    expect(fn () => Livewire::actingAs(User::factory()->create())->test(Addresses::class)->set('editingId', $address->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('shows the order history empty state and the address summary on the account page', function (): void {
    $user = User::factory()->create();
    saveAddress($user);

    $this->actingAs($user)->get(route('account'))->assertOk()
        ->assertSee(__('store.account.orders_title'))
        ->assertSee(__('store.account.orders_empty'))
        ->assertSee(trans_choice('store.account.addresses_summary', 1, ['count' => 1]))
        ->assertSee(route('account.addresses'));
});

it('does not record account pages in analytics', function (): void {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36')
        ->actingAs(User::factory()->create());

    $this->get(route('account'))->assertOk();
    $this->get(route('account.addresses'))->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

it('deletes addresses with the account', function (): void {
    $user = User::factory()->create();
    saveAddress($user);

    $user->delete();

    expect(Address::query()->count())->toBe(0);
});

it('takes the region from the server, not from the browser', function (): void {
    $user = User::factory()->create();

    // Area ID karangan (tidak pernah muncul di hasil pencarian) ditolak.
    fillAddressForm(Livewire::actingAs($user)->test(Addresses::class)->call('create'))
        ->set('form.area_id', 'IDNP-KARANGAN')
        ->call('save')
        ->assertHasErrors('form.area_id');

    // Nama wilayah yang diubah di browser ditimpa data wilayah yang dipilih.
    fillAddressForm(Livewire::actingAs($user)->test(Addresses::class)->call('create'))
        ->set('form.district', 'Kecamatan Palsu')
        ->set('form.postal_code', '99999')
        ->call('save')
        ->assertHasNoErrors();

    $address = Address::query()->sole();
    expect($address->district)->toBe('Barabai')->and($address->postal_code)->toBe('71311');
});

it('searches regions and shows helpful messages', function (): void {
    $component = Livewire::actingAs(User::factory()->create())->test(Addresses::class)->call('create');

    $component->set('form.area_query', 'Te')->assertSet('areaResults', []);
    $component->set('form.area_query', 'tebet')->assertSee('Tebet, Jakarta Selatan, DKI Jakarta 12810');
    $component->set('form.area_query', 'Atlantis')->assertSee(__('store.address.area_none'));

    app(ShippingProvider::class)->fail();
    $component->set('form.area_query', 'Banjarmasin')->assertSee(__('store.address.area_unavailable'));
});
