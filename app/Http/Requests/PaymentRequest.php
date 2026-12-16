<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Bilty;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PaymentRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'gt:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque'],
            'payment_date' => ['nullable', 'date'],
            'delivery_staff_id' => ['nullable', 'integer', 'exists:delivery_staff,id'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Payment amount is required.',
            'amount.numeric' => 'Payment amount must be a valid number.',
            'amount.gt' => 'Payment amount must be greater than zero.',
            'payment_method.in' => 'Selected payment method is invalid (must be cash, bank transfer, or cheque).',
            'delivery_staff_id.exists' => 'Selected delivery staff member does not exist.',
        ];
    }

    /**
     * Additional validation against Bilty balance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $bilty = $this->route('bilty');
            if ($bilty instanceof Bilty) {
                if ($bilty->payment_status === 'paid' || (float) $bilty->balance_amount <= 0.0) {
                    $validator->errors()->add(
                        'amount',
                        'This bilty consignment has already been fully paid and settled.'
                    );
                    return;
                }

                $amount = (float) $this->input('amount', 0);
                $discount = (float) $this->input('discount_amount', 0);
                $balance = (float) $bilty->balance_amount;

                if (($amount + $discount) > $balance) {
                    $validator->errors()->add(
                        'amount',
                        sprintf('Payment + Discount (Rs %s) cannot exceed the outstanding balance (Rs %s).', number_format($amount + $discount, 2), number_format($balance, 2))
                    );
                }
            }
        });
    }
}
