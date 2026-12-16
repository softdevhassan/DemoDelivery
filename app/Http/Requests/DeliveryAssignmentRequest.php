<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Bilty;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DeliveryAssignmentRequest extends FormRequest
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
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => [
                'required',
                'integer',
                Rule::exists('delivery_staff', 'id')->where('is_active', true),
            ],
            'delivery_status' => ['nullable', 'string', 'in:assigned,out_for_delivery'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bilty_ids' => ['nullable', 'array'],
            'bilty_ids.*' => ['integer', 'exists:bilties,id'],
            'bilty_codes' => ['nullable', 'array'],
            'bilty_codes.*' => ['string', 'exists:bilties,code'],
        ];
    }

    /**
     * Custom messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'staff_ids.required' => 'At least one delivery staff member must be selected.',
            'staff_ids.min' => 'Please select at least one delivery boy.',
            'staff_ids.*.exists' => 'Selected delivery staff member is either inactive or does not exist.',
        ];
    }

    /**
     * Prevent assigning or dispatching already delivered consignments.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $bilty = $this->route('bilty');
            if ($bilty instanceof Bilty && $bilty->delivery_status === 'delivered') {
                $validator->errors()->add(
                    'bilty',
                    'Cannot dispatch or assign consignment that has already been delivered.'
                );
            }

            if (! empty($this->input('bilty_ids'))) {
                $deliveredCount = Bilty::whereIn('id', $this->input('bilty_ids'))
                    ->where('delivery_status', 'delivered')
                    ->count();

                if ($deliveredCount > 0) {
                    $validator->errors()->add(
                        'bilty_ids',
                        'One or more selected bilties have already been marked as Delivered.'
                    );
                }
            }

            if (! empty($this->input('bilty_codes'))) {
                $deliveredCount = Bilty::whereIn('code', $this->input('bilty_codes'))
                    ->where('delivery_status', 'delivered')
                    ->count();

                if ($deliveredCount > 0) {
                    $validator->errors()->add(
                        'bilty_codes',
                        'One or more selected bilties have already been marked as Delivered.'
                    );
                }
            }
        });
    }
}
