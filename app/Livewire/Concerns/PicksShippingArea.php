<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Checkout\SearchShippingAreas;
use App\Livewire\Forms\AddressForm;
use App\Models\Address;
use App\Shipping\ShippingArea;
use App\Shipping\ShippingUnavailable;
use Illuminate\Validation\ValidationException;

/**
 * Pilihan wilayah (kecamatan + kode pos) dari API ongkir untuk AddressForm di properti `form`.
 * Provinsi/kota/kecamatan/kode pos selalu diisi ulang dari data server saat disimpan.
 *
 * @property AddressForm $form
 */
trait PicksShippingArea
{
    /** @var list<array{id: string, label: string}> */
    public array $areaResults = [];

    public ?string $areaMessage = null;

    public function updatedFormAreaQuery(): void
    {
        $this->areaResults = [];
        $this->areaMessage = null;
        $this->resetErrorBag('form.area_query');
        $query = trim($this->form->area_query);
        if (mb_strlen($query) < SearchShippingAreas::MIN_QUERY) {
            return;
        }

        try {
            $areas = app(SearchShippingAreas::class)->handle($query, (string) request()->ip());
        } catch (ShippingUnavailable) {
            $this->areaMessage = __('store.address.area_unavailable');

            return;
        } catch (ValidationException $exception) {
            $this->areaMessage = (string) collect($exception->errors())->flatten()->first();

            return;
        }

        $this->areaResults = array_map(fn (ShippingArea $area): array => ['id' => $area->id, 'label' => $area->label()], $areas);
        if ($areas === []) {
            $this->areaMessage = __('store.address.area_none');
        }
    }

    public function chooseArea(mixed $id): void
    {
        $area = is_string($id) ? app(SearchShippingAreas::class)->find($id) : null;
        if ($area === null) {
            $this->areaMessage = __('store.address.area_expired');

            return;
        }

        $this->fillArea($area);
        $this->form->area_query = '';
        $this->areaResults = [];
        $this->areaMessage = null;
        $this->resetErrorBag('form.area_id');
    }

    public function clearArea(): void
    {
        $this->form->area_id = '';
        $this->form->area_label = '';
        $this->form->province = $this->form->city = $this->form->district = $this->form->postal_code = '';
    }

    protected function resetAreaPicker(): void
    {
        $this->areaResults = [];
        $this->areaMessage = null;
    }

    /**
     * Sebelum validasi: isi wilayah dari data server. Area yang sama dengan alamat yang sedang
     * diubah dipakai apa adanya; area baru harus berasal dari hasil pencarian tadi.
     */
    protected function resolveChosenArea(?Address $editing): void
    {
        $id = $this->form->area_id;
        if ($id === '') {
            return;
        }

        if ($editing !== null && $editing->area_id === $id) {
            $this->form->province = $editing->province;
            $this->form->city = $editing->city;
            $this->form->district = $editing->district;
            $this->form->postal_code = $editing->postal_code;

            return;
        }

        $area = app(SearchShippingAreas::class)->find($id);
        if ($area === null) {
            $this->clearArea();
            throw ValidationException::withMessages(['form.area_id' => __('store.address.area_expired')]);
        }

        $this->fillArea($area);
    }

    private function fillArea(ShippingArea $area): void
    {
        $this->form->area_id = $area->id;
        $this->form->area_label = $area->label();
        $this->form->province = $area->province;
        $this->form->city = $area->city;
        $this->form->district = $area->district;
        $this->form->postal_code = $area->postalCode;
    }
}
