<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TruckArrivalDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (empty($this->input('challan_no')) && ! empty($this->input('voucher_no'))) {
            $this->merge(['challan_no' => $this->input('voucher_no')]);
        }
        if (empty($this->input('voucher_no')) && ! empty($this->input('challan_no'))) {
            $this->merge(['voucher_no' => $this->input('challan_no')]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:50'],
            'vendor_id' => ['nullable'],
            'truck_id' => ['nullable'],
            'truck_no' => ['nullable', 'string', 'max:50'],
            'arrival_date' => ['nullable', 'date'],
            'origin_station' => ['nullable', 'string', 'max:100'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'challan_no' => ['nullable', 'string', 'max:100'],
            'voucher_no' => ['nullable', 'string', 'max:100'],
            'declared_bilty_count' => ['nullable', 'integer', 'min:0'],
            'declared_voucher_amount' => ['nullable', 'numeric', 'min:0'],
            'driver_paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => ['nullable'],

            'bilties' => ['nullable', 'array'],
            'bilties.*.id' => ['nullable'],
            'bilties.*.code' => ['nullable', 'string', 'max:50'],
            'bilties.*.manual_bilty_no' => ['nullable', 'string', 'max:50'],
            'bilties.*.party_id' => ['nullable'],
            'bilties.*.receiver_name' => ['nullable', 'string', 'max:150'],
            'bilties.*.receiver_phone' => ['nullable', 'string', 'max:50'],
            'bilties.*.receiver_address' => ['nullable', 'string', 'max:255'],
            'bilties.*.sender_name' => ['nullable', 'string', 'max:150'],
            'bilties.*.item_name' => ['nullable', 'string', 'max:150'],
            'bilties.*.weight' => ['nullable', 'string', 'max:50'],
            'bilties.*.booked_packages' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.received_packages' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.freight_amount' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.labour_amount' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.other_charges' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.payment_type' => ['nullable', 'string', 'max:50'],
        ];
    }
}
