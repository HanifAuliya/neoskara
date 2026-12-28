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

function biteship(): BiteshipShippingProvider
{
    return new BiteshipShippingProvider('biteship_test.rahasia', 'https://api.biteship.com', '71311');
}

/** Contoh jawaban dari dokumentasi Biteship, dipendekkan. */
function biteshipPricing(): array
{
    return [
        'success' => true,
        'object' => 'courier_pricing',
        'code' => 20001007,
        'destination' => [
            'postal_code' => 71352,
            'administrative_division_level_1_name' => 'Kalimantan Selatan',
            'administrative_division_level_2_name' => 'Hulu Sungai Tengah',
            'administrative_division_level_3_name' => 'Pandawan',
        ],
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

it('asks Biteship for rates by postal code with the key only in the header', function (): void {
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(biteshipPricing())]);

    $quote = biteship()->rates(new ShippingDestination('71352', '', 'Barabai', 'Kalimantan Selatan'), 750, ['jne', 'sicepat', 'jnt'], 300000);
    $rates = $quote->rates;

    expect($rates)->toHaveCount(2)
        ->and($rates[0]->key())->toBe('jne:reg')
        ->and($rates[0]->price)->toBe(18000)
        ->and($rates[0]->etd)->toBe('2-3 hari')
        ->and($rates[1]->key())->toBe('sicepat:best')
        ->and($quote->destinationLabel)->toBe('Pandawan, Hulu Sungai Tengah, Kalimantan Selatan 71352');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.biteship.com/v1/rates/couriers'
        && $request->header('Authorization') === ['biteship_test.rahasia']
        && $request['origin_postal_code'] === 71311
        && $request['destination_postal_code'] === 71352
        && ! isset($request['origin_area_id'])
        && $request['couriers'] === 'jne,sicepat,jnt'
        && $request['items'][0]['weight'] === 750
        && $request['items'][0]['value'] === 300000
        && $request['items'][0]['category'] === 'fashion');
});

it('treats "no courier for this place" as no rates, and other failures as unavailable', function (): void {
    Http::fake(['*' => Http::sequence()
        ->push(['success' => false, 'code' => 40001010, 'error' => 'No courier available'], 400)
        ->push(['success' => false, 'code' => 42200000, 'error' => 'quota'], 422)
        ->push('Bad gateway', 502)]);
    $destination = new ShippingDestination('99999', 'A', 'B', 'C');

    expect(biteship()->rates($destination, 250, ['jne'], 1)->rates)->toBe([]);
    expect(fn () => biteship()->rates($destination, 250, ['jne'], 1))->toThrow(ShippingUnavailable::class);
    expect(fn () => biteship()->rates($destination, 250, ['jne'], 1))->toThrow(ShippingUnavailable::class);
});

it('reports a connection failure as unavailable instead of crashing checkout', function (): void {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(fn () => biteship()->rates(new ShippingDestination('71311', 'A', 'B', 'C'), 250, ['jne'], 1))
        ->toThrow(ShippingUnavailable::class);
});

it('uses Biteship when configured and refuses to run without a key', function (): void {
    config(['shipping.driver' => 'biteship', 'services.biteship.api_key' => null]);
    app()->forgetInstance(ShippingProvider::class);
    expect(app(ShippingProvider::class))->toBeInstanceOf(UnavailableShippingProvider::class);

    config(['services.biteship.api_key' => 'biteship_test.rahasia']);
    app()->forgetInstance(ShippingProvider::class);
    expect(app(ShippingProvider::class))->toBeInstanceOf(BiteshipShippingProvider::class);

    Http::fake(['*' => Http::response(biteshipPricing())]);
    $quote = app(GetShippingRates::class)->handle(new ShippingDestination('71352', '', 'Barabai', 'Kalimantan Selatan'), 500, 150000);
    expect(array_map(fn ($rate) => $rate->key(), $quote->rates))->toBe(['jne:reg', 'sicepat:best']);
});
