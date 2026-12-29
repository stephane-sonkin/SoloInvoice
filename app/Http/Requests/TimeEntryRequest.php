<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\TimeEntry;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TimeEntryRequest extends FormRequest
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
        // Nothing to check on invoiced time or on an archived project: the controller refuses it
        // with its own message, which must win over the field errors.
        if ($this->isRefusedByController()) {
            return [];
        }

        return [
            'worked_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'hours' => ['nullable', 'integer', 'between:0,24'],
            'minutes' => ['nullable', 'integer', 'between:0,59'],
            'description' => ['required', 'string', 'max:255'],
            'billable' => ['boolean'],
        ];
    }

    /**
     * Check the total duration, once hours and minutes are valid on their own.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->isRefusedByController() || $validator->errors()->hasAny(['hours', 'minutes'])) {
                    return;
                }

                $total = $this->integer('hours') * 60 + $this->integer('minutes');

                if ($total === 0) {
                    $validator->errors()->add('hours', 'Please enter a duration.');
                }

                if ($total > 24 * 60) {
                    $validator->errors()->add('hours', 'The duration cannot be more than 24 hours.');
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
            'worked_on.required' => 'Please choose a date.',
            'worked_on.date_format' => 'Please choose a valid date.',
            'worked_on.before_or_equal' => 'The date cannot be in the future.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // An unchecked checkbox sends nothing: it means "not billable".
        if (! $this->has('billable')) {
            $this->merge(['billable' => false]);
        }

        // People type "05" or "00" minutes: the integer rule refuses a leading zero.
        foreach (['hours', 'minutes'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && ctype_digit($value)) {
                // 4 digits are enough to be refused as too big; a huge number cannot become an integer.
                $this->merge([$field => (int) substr(ltrim($value, '0'), 0, 4)]);
            }
        }

        // The browser counts a line break as 1 character but sends 2 (\r\n).
        $description = $this->input('description');

        if (is_string($description)) {
            $this->merge(['description' => str_replace("\r\n", "\n", $description)]);
        }
    }

    private function isRefusedByController(): bool
    {
        // The project is in the address to log time, and behind the entry to correct it.
        $timeEntry = $this->route('timeEntry');

        if ($timeEntry instanceof TimeEntry && $timeEntry->isInvoiced()) {
            return true;
        }

        $project = $timeEntry instanceof TimeEntry ? $timeEntry->project : $this->route('project');

        return $project instanceof Project && $project->isArchived();
    }
}
