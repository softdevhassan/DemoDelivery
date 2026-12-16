<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\DeliveryStaff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryStaffRequest extends FormRequest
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
        $staff = $this->route('delivery_staff');
        $staffId = $staff instanceof DeliveryStaff ? $staff->id : ($staff ? DeliveryStaff::where('code', $staff)->value('id') : null);

        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cnic' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('delivery_staff', 'cnic')->ignore($staffId),
            ],
            'ntn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            'vehicle_reg_no' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }
    }
}
