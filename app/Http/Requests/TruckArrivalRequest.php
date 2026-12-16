<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TruckArrivalRequest extends FormRequest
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
        if (empty($this->input('declared_bilty_count')) && is_array($this->input('bilties'))) {
            $this->merge(['declared_bilty_count' => count($this->input('bilties'))]);
        }
        if (is_array($this->input('bilties'))) {
            $bilties = $this->input('bilties');
            foreach ($bilties as $i => $row) {
                if (!array_key_exists('receiver_name', $row)) {
                    $bilties[$i]['receiver_name'] = 'Walk-in Customer';
                }
                if (!array_key_exists('item_name', $row)) {
                    $bilties[$i]['item_name'] = 'General Goods';
                }
                if (!array_key_exists('booked_packages', $row)) {
                    $bilties[$i]['booked_packages'] = 1;
                }
                if (!array_key_exists('received_packages', $row)) {
                    $bilties[$i]['received_packages'] = 1;
                }
            }
            $this->merge(['bilties' => $bilties]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:50'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'case_type' => ['nullable', 'string', 'in:own_truck,vendor_truck'],
            'total_freight' => ['nullable', 'numeric', 'min:0'],
            'total_voucher' => ['nullable', 'numeric', 'min:0'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'commission_type' => ['nullable', 'string', 'in:add,deduct,own_truck,vendor_truck'],
            'origin_total' => ['nullable', 'numeric', 'min:0'],
            'goods_rent' => ['nullable', 'numeric', 'min:0'],
            'paid_bilties_total' => ['nullable', 'numeric', 'min:0'],
            'subtotal_balance' => ['nullable', 'numeric'],
            'local_addition_total' => ['nullable', 'numeric', 'min:0'],
            'net_vendor_payable' => ['nullable', 'numeric', 'min:0'],
            'truck_id' => [empty($this->input('truck_no')) ? 'required' : 'nullable', 'integer', 'exists:trucks,id'],
            'truck_no' => ['nullable', 'string', 'max:50'],
            'arrival_date' => ['required', 'date'],
            'origin_station' => ['required', 'string', 'max:100'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'challan_no' => ['required', 'string', 'max:100'],
            'voucher_no' => ['nullable', 'string', 'max:100'],
            'declared_bilty_count' => ['required', 'integer', 'min:1'],
            'declared_voucher_amount' => ['nullable', 'numeric', 'min:0'],
            'driver_paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'bilties' => ['required', 'array', 'min:1'],
            'bilties.*.manual_bilty_no' => ['required', 'string', 'max:50'],
            'bilties.*.party_id' => ['nullable', 'integer', 'exists:parties,id'],
            'bilties.*.receiver_name' => ['required', 'string', 'max:150'],
            'bilties.*.receiver_phone' => ['nullable', 'string', 'max:50'],
            'bilties.*.receiver_address' => ['nullable', 'string', 'max:255'],
            'bilties.*.sender_name' => ['nullable', 'string', 'max:150'],
            'bilties.*.item_name' => ['required', 'string', 'max:150'],
            'bilties.*.weight' => ['nullable', 'string', 'max:50'],
            'bilties.*.booked_packages' => ['required', 'integer', 'min:1'],
            'bilties.*.received_packages' => ['required', 'integer', 'min:0'],
            'bilties.*.freight_amount' => ['required', 'numeric', 'min:0'],
            'bilties.*.labour_amount' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.other_charges' => ['nullable', 'numeric', 'min:0'],
            'bilties.*.payment_type' => ['nullable', 'in:to_pay,paid,monthly_credit'],
            'bilties.*.is_pp' => ['nullable', 'boolean'],
            'bilties.*.delivery_staff_id' => ['nullable', 'integer', 'exists:delivery_staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'truck_id.required' => 'Please select an incoming truck.',
            'truck_id.exists' => 'The selected truck is invalid.',
            'arrival_date.required' => 'Arrival date is required.',
            'challan_no.required' => 'Lahore voucher number is required.',
            'declared_bilty_count.required' => 'Total bilty count is required.',
            'bilties.required' => 'At least one bilty row is required.',
            'bilties.min' => 'At least one bilty row is required.',
            'bilties.*.manual_bilty_no.required' => 'Bilty # is required for all rows.',
            'bilties.*.manual_bilty_no.distinct' => 'Duplicate bilty number in the same manifest is not allowed.',
            'bilties.*.receiver_name.required' => 'Receiver name is required for all rows.',
            'bilties.*.item_name.required' => 'Item description is required for all rows.',
            'bilties.*.booked_packages.required' => 'Booked packages count is required.',
            'bilties.*.received_packages.required' => 'Received packages count is required.',
            'bilties.*.freight_amount.required' => 'Freight amount is required.',
            'bilties.*.payment_type.required' => 'Payment type must be selected.',
        ];
    }

    /**
     * Additional validation for declared voucher amount vs consignment freights.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ((float) $this->input('declared_voucher_amount', 0) > 0) {
                $biltiesFreight = collect($this->input('bilties', []))->sum(fn ($b) => (float) ($b['freight_amount'] ?? 0));
                $declared = (float) $this->input('declared_voucher_amount');

                // If bilties total is more than double the declared voucher amount or exceeds by more than 50,000, reject with clear error:
                if ($biltiesFreight > ($declared * 2) && ($biltiesFreight - $declared) > 5000) {
                    $validator->errors()->add(
                        'declared_voucher_amount',
                        sprintf('Total consignment freight (Rs %s) severely exceeds declared voucher amount (Rs %s). Please verify or correct the voucher amount.', number_format($biltiesFreight, 2), number_format($declared, 2))
                    );
                }
            }
        });
    }
}
