<?php

declare(strict_types=1);

use App\Actions\Checkout\GetShippingRates;
use App\Shipping\Biteship\BiteshipShippingProvider;
use App\Shipping\ShippingDestination;
use App\Shipping\ShippingProvider;
use App\Shipping\ShippingUnavailable;
use App\Shipping\UnavailableShippingProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function biteship(?string $originAreaId = 'IDNP-ORIGIN-BARABAI'): BiteshipShippingProvider
{
    return new BiteshipShippingProvider('biteship_test.rahasia', 'https://api.biteship.com', $originAreaId, '71311');
}

/** Contoh jawaban dari dokumentasi Biteship, dipendekkan. */
function biteshipPricing(): array
{
    return [
        'success' => true,
        'object' => 'courier_pricing',
        'code' => 20001007,
        'pricing' => [
            ['courier_name' => 'JNE', 'courier_code' => 'jne', 'courier_service_name' => 'Reguler', 'courier_service_code' => 'reg', 'shipment_duration_range' => '2 - 3', 'shipment_duration_unit' => 'days', 'shipping_fee' => 18000, 'price' => 18000],
            ['courier_name' => 'SiCepat', 'courier_code' => 'sicepat', 'courier_service_name' => 'Besok Sampai Tujuan', 'courier_service_code' => 'best', 'shipment_duration_range' => '1', 'shipment_duration_unit' => 'days', 'price' => 32000],
            // Harga pecahan / tidak ada: dibuang.
            ['courier_name' => 'Aneh', 'courier_code' => 'jnt', 'courier_service_code' => 'ez', 'price' => 12000.5],
            ['courier_name' => 'Kosong', 'courier_code' => 'pos', 'courier_service_code' => 'kilat'],
        ],
    ];
}

beforeEach(fn () => Cache::flush());

it('asks Biteship for rates by area id with the key only in the header', function (): void {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipPricing())]);

    $rates = biteship()->rates(new ShippingDestination('12810', 'Tebet', 'Jakarta Selatan', 'DKI Jakarta', 'IDNP-TEBET'), 750, ['jne', 'sicepat', 'jnt'], 300000);

    expect($rates)->toHaveCount(2)
        ->and($rates[0]->key())->toBe('jne:reg')
        ->and($rates[0]->price)->toBe(18000)
        ->and($rates[0]->etd)->toBe('2-3 hari')
        ->and($rates[1]->key())->toBe('sicepat:best');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.biteship.com/v1/rates/couriers'
        && $request->header('Authorization') === ['biteship_test.rahasia']
        && $request['origin_area_id'] === 'IDNP-ORIGIN-BARABAI'
        && $request['destination_area_id'] === 'IDNP-TEBET'
        && ! isset($request['origin_postal_code'])
        && $request['couriers'] === 'jne,sicepat,jnt'
        && $request['items'][0]['weight'] === 750
        && $request['items'][0]['value'] === 300000
        && $request['items'][0]['category'] === 'fashion');
});

it('falls back to postal codes when an address has no area id', function (): void {
    Http::fake(['*' => Http::response(biteshipPricing())]);

    biteship()->rates(new ShippingDestination('70111', 'Banjarmasin Tengah', 'Banjarmasin', 'Kalimantan Selatan'), 250, ['jne'], 100000);
    biteship(originAreaId: null)->rates(new ShippingDestination('70111', 'X', 'Y', 'Z', 'IDNP-X'), 250, ['jne'], 100000);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request['origin_postal_code'] === 71311
        && $request['destination_postal_code'] === 70111
        && ! isset($request['destination_area_id']));
});

it('treats "no courier for this place" as no rates, and other failures as unavailable', function (): void {
    Http::fake(['*' => Http::sequence()
        ->push(['success' => false, 'code' => 40001010, 'error' => 'No courier available'], 400)
        ->push(['success' => false, 'code' => 42200000, 'error' => 'quota'], 422)
        ->push('Bad gateway', 502)]);
    $destination = new ShippingDestination('99999', 'A', 'B', 'C');

    expect(biteship()->rates($destination, 250, ['jne'], 1))->toBe([]);
    expect(fn () => biteship()->rates($destination, 250, ['jne'], 1))->toThrow(ShippingUnavailable::class);
    expect(fn () => biteship()->rates($destination, 250, ['jne'], 1))->toThrow(ShippingUnavailable::class);
});

it('reports a connection failure as unavailable instead of crashing checkout', function (): void {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(fn () => biteship()->rates(new ShippingDestination('71311', 'A', 'B', 'C'), 250, ['jne'], 1))
        ->toThrow(ShippingUnavailable::class);
});

it('searches areas through the Maps API', function (): void {
    Http::fake(['api.biteship.com/v1/maps/areas*' => Http::response([
        'success' => true,
        'areas' => [
            ['id' => 'IDNP-BRB', 'name' => 'Barabai, Hulu Sungai Tengah, Kalimantan Selatan. 71311', 'administrative_division_level_1_name' => 'Kalimantan Selatan', 'administrative_division_level_2_name' => 'Hulu Sungai Tengah', 'administrative_division_level_3_name' => 'Barabai', 'postal_code' => 71311],
            ['name' => 'tanpa id'],
        ],
    ])]);

    $areas = biteship()->searchAreas('Barabai');

    expect($areas)->toHaveCount(1)
        ->and($areas[0]->id)->toBe('IDNP-BRB')
        ->and($areas[0]->postalCode)->toBe('71311')
        ->and($areas[0]->label())->toBe('Barabai, Hulu Sungai Tengah, Kalimantan Selatan 71311');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && str_contains($request->url(), 'countries=ID')
        && $request['input'] === 'Barabai'
        && $request['type'] === 'single');
});

it('uses Biteship when configured and refuses to run without a key', function (): void {
    config(['shipping.driver' => 'biteship', 'services.biteship.api_key' => null]);
    app()->forgetInstance(ShippingProvider::class);
    expect(app(ShippingProvider::class))->toBeInstanceOf(UnavailableShippingProvider::class);

    config(['services.biteship.api_key' => 'biteship_test.rahasia', 'shipping.origin.area_id' => 'IDNP-ORIGIN']);
    app()->forgetInstance(ShippingProvider::class);
    expect(app(ShippingProvider::class))->toBeInstanceOf(BiteshipShippingProvider::class);

    Http::fake(['*' => Http::response(biteshipPricing())]);
    $rates = app(GetShippingRates::class)->handle(new ShippingDestination('12810', 'Tebet', 'Jaksel', 'DKI', 'IDNP-TEBET'), 500, 150000);
    expect(array_map(fn ($rate) => $rate->key(), $rates))->toBe(['jne:reg', 'sicepat:best']);
});
