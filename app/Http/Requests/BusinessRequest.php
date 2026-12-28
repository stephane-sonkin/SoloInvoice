<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BusinessRequest extends FormRequest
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
            'business_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:30'],
            // The rate is typed in dollars (e.g. 75.50).
            'default_hourly_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:10000'],
            'default_payment_days' => ['required', 'integer', 'min:0', 'max:365'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // The browser counts a line break as 1 character but sends 2 (\r\n).
        $address = $this->input('address');

        if (is_string($address)) {
            $this->merge(['address' => str_replace("\r\n", "\n", $address)]);
        }
    }
}
