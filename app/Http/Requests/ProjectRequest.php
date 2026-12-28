<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
            // The client must exist AND belong to the signed-in user.
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', Auth::id()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            // The rate is typed in dollars (e.g. 75.50).
            'hourly_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:10000'],
        ];
    }

    /**
     * Get the custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Please choose a client.',
            'client_id.integer' => 'Please choose a valid client.',
            'client_id.exists' => 'Please choose a valid client.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // The browser counts a line break as 1 character but sends 2 (\r\n).
        $description = $this->input('description');

        if (is_string($description)) {
            $this->merge(['description' => str_replace("\r\n", "\n", $description)]);
        }
    }
}
