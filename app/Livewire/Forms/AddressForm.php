<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Actions\Account\Addresses\AddressData;
use App\Models\Address;
use App\Rules\IndonesianPhone;
use Livewire\Form;

class AddressForm extends Form
{
    public string $label = '';

    public string $recipient_name = '';

    public string $phone = '';

    public string $province = '';

    public string $city = '';

    public string $district = '';

    public string $postal_code = '';

    public string $street = '';

    /** Diisi server dari wilayah yang dipilih (PicksShippingArea), bukan diketik. */
    public string $area_id = '';

    public string $area_query = '';

    public string $area_label = '';

    public bool $is_default = false;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', new IndonesianPhone],
            'province' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'postal_code' => ['required', 'string', 'regex:/^[1-9]\d{4}$/'],
            'street' => ['required', 'string', 'min:10', 'max:500'],
            'is_default' => ['boolean'],
            'area_id' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'postal_code.regex' => __('store.address.postal_invalid'),
            'area_id.required' => __('store.address.area_required'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        $attributes = [];
        foreach (['label', 'recipient_name', 'phone', 'province', 'city', 'district', 'postal_code', 'street', 'area_id'] as $field) {
            $attributes[$field] = __('store.address.'.$field);
        }

        return $attributes;
    }

    public function fillFrom(Address $address): void
    {
        $this->label = $address->label;
        $this->recipient_name = $address->recipient_name;
        $this->phone = $address->phone;
        $this->province = $address->province;
        $this->city = $address->city;
        $this->district = $address->district;
        $this->postal_code = $address->postal_code;
        $this->street = $address->street;
        $this->is_default = $address->is_default;
        $this->area_id = (string) $address->area_id;
        $this->area_label = $address->area_id === null ? '' : "{$address->district}, {$address->city}, {$address->province} {$address->postal_code}";
    }

    public function data(): AddressData
    {
        return AddressData::fromArray($this->only([
            'label', 'recipient_name', 'phone', 'province', 'city', 'district', 'postal_code', 'street', 'area_id',
        ]));
    }
}
