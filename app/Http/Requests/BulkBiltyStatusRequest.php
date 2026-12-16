<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkBiltyStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('delivery_status') && ! $this->has('status')) {
            $this->merge(['status' => $this->input('delivery_status')]);
        }

        if ($this->has('notes') && ! $this->has('remarks')) {
            $this->merge(['remarks' => $this->input('notes')]);
        }

        if ($this->has('bilty_codes') && ! $this->has('bilty_ids')) {
            $this->merge(['bilty_ids' => $this->input('bilty_codes')]);
        }

        if ($this->has('bilty_ids') && is_array($this->input('bilty_ids'))) {
            $this->merge([
                'bilty_ids' => array_map('strval', $this->input('bilty_ids')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['required', 'string'],
            'status' => ['required', 'string', 'in:in_warehouse,out_for_delivery,delivered'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bilty_ids.required' => 'At least one bilty must be selected.',
            'bilty_ids.min' => 'At least one bilty must be selected.',
            'status.required' => 'Delivery status is required.',
            'status.in' => 'Selected delivery status is invalid.',
        ];
    }
}
