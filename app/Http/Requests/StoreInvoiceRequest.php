<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\CreateInvoice;
use App\Models\Client;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInvoiceRequest extends FormRequest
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
        // Without a business name the controller refuses with its own message,
        // which must win over the field errors.
        if ($this->isMissingBusinessName()) {
            return [];
        }

        return [
            // The client must exist AND belong to the signed-in user.
            'client_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('clients', 'id')->where('user_id', Auth::id()),
            ],
            // The entries themselves are checked in after(), to report a single message on this field.
            'time_entries' => ['bail', 'required', 'array', 'min:1'],
            'issued_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'due_on' => ['bail', 'required', 'date_format:Y-m-d', 'before:2100-01-01'],
        ];
    }

    /**
     * Checks that need several fields, once each of them is valid on its own.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        if ($this->isMissingBusinessName()) {
            return [];
        }

        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['issued_on', 'due_on'])) {
                    return;
                }

                // Both dates are written Y-m-d, so they compare as text.
                if ($this->string('due_on')->value() < $this->string('issued_on')->value()) {
                    $validator->errors()->add('due_on', 'The due date cannot be before the issue date.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['client_id', 'time_entries'])) {
                    return;
                }

                $sent = $this->array('time_entries');

                // Only whole numbers, each sent once: text, a nested array or a huge number is dropped here.
                $ids = array_values(array_unique(array_filter(array_map(
                    fn (mixed $id): int => (int) filter_var($id, FILTER_VALIDATE_INT),
                    $sent,
                ))));

                $client = Client::query()->where('user_id', Auth::id())->findOrFail($this->integer('client_id'));

                if (count($ids) !== count($sent) || $client->invoiceableTimeEntries($ids)->count() !== count($ids)) {
                    $validator->errors()->add('time_entries', CreateInvoice::UNAVAILABLE_TIME_MESSAGE);
                }
            },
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
            'time_entries.required' => 'Choose at least one time entry.',
            'time_entries.array' => 'Choose at least one time entry.',
            'time_entries.min' => 'Choose at least one time entry.',
            'issued_on.required' => 'Please choose an issue date.',
            'issued_on.date_format' => 'Please choose a valid issue date.',
            'issued_on.before_or_equal' => 'The issue date cannot be in the future.',
            'due_on.required' => 'Please choose a due date.',
            'due_on.date_format' => 'Please choose a valid due date.',
            'due_on.before' => 'The due date must be before 2100.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // A single value sent as a list would break the form when it is displayed again.
        foreach (['client_id', 'issued_on', 'due_on'] as $field) {
            if (is_array($this->input($field))) {
                $this->merge([$field => null]);
            }
        }
    }

    private function isMissingBusinessName(): bool
    {
        return blank($this->user()?->business_name);
    }
}
