<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Party;
use Illuminate\Foundation\Http\FormRequest;

class PartyRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_monthly_credit' => ['nullable', 'boolean'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric'],
            'opening_balance_type' => ['nullable', 'in:debit,credit'],
            'opening_date' => ['nullable', 'date'],
            'balance' => ['nullable', 'numeric'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $merges = [];
        if ($this->has('is_monthly_credit')) {
            $merges['is_monthly_credit'] = filter_var($this->input('is_monthly_credit'), FILTER_VALIDATE_BOOLEAN);
        }
        if ($this->has('is_active')) {
            $merges['is_active'] = filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN);
        }
        if (!empty($merges)) {
            $this->merge($merges);
        }
    }
}
