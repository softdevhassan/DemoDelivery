<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BiltyStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delivery_status' => [
                'required',
                'string',
                'in:in_warehouse,assigned,out_for_delivery,delivered,partial_delivered,returned',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v): void {
            $bilty = $this->route('bilty');
            if ($bilty instanceof \App\Models\Bilty) {
                if ($this->input('delivery_status') === 'delivered' && $bilty->delivery_status === 'in_warehouse' && $bilty->deliveryAssignments()->count() === 0) {
                    $v->errors()->add('delivery_status', 'Cannot mark consignment as Delivered directly from warehouse without prior dispatch or delivery assignment.');
                }
            }
        });
    }

    /**
     * Custom messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_status.required' => 'Delivery status is required.',
            'delivery_status.in' => 'Selected delivery status is invalid.',
        ];
    }
}
