<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'project_id',
    'worked_on',
    'minutes',
    'description',
    'billable',
    'invoice_line_id',
])]
class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'worked_on' => 'date',
            'minutes' => 'integer',
            'billable' => 'boolean',
        ];
    }

    /**
     * Find the entry for a URL, among the signed-in user's entries only.
     *
     * Someone else's entry gives a 404, like a project.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        // MySQL compares '5abc' with an id as 5: only digits can designate an entry.
        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        return $this->where($field ?? $this->getRouteKeyName(), $value)
            ->where('user_id', Auth::id())
            ->first();
    }

    /**
     * The duration stored in minutes, from the hours and minutes of the form. An empty field counts as 0.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function minutesFromForm(array $attributes): int
    {
        $hours = $attributes['hours'] ?? 0;
        $minutes = $attributes['minutes'] ?? 0;

        return (is_numeric($hours) ? (int) $hours : 0) * 60 + (is_numeric($minutes) ? (int) $minutes : 0);
    }

    /**
     * A readable duration, for one entry or for a total: 90 gives "1 h 30 min".
     */
    public static function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return "{$remainingMinutes} min";
        }

        if ($remainingMinutes === 0) {
            return "{$hours} h";
        }

        return "{$hours} h {$remainingMinutes} min";
    }

    /**
     * The quantity billed on an invoice, in hours with 2 decimals: 50 min gives "0.83".
     */
    public function billedQuantity(): string
    {
        $hundredths = $this->billedHundredths();

        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    /**
     * The amount billed on an invoice, in cents. null when there is no hourly rate.
     *
     * It is computed from the rounded quantity (0.83 h x $75.00 = $62.25), so the client can redo the sum.
     */
    public function billedAmount(): ?int
    {
        $rate = $this->project?->effectiveHourlyRate();

        if ($rate === null) {
            return null;
        }

        // Whole numbers only: adding 50 rounds to the nearest cent.
        return intdiv($this->billedHundredths() * $rate + 50, 100);
    }

    public function isInvoiced(): bool
    {
        return $this->invoice_line_id !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<InvoiceLine, $this>
     */
    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class);
    }

    /**
     * The duration in hundredths of an hour, rounded to the nearest one: 50 min gives 83.
     */
    private function billedHundredths(): int
    {
        // Whole numbers only (no float): adding 30 before dividing by 60 rounds to the nearest.
        return intdiv($this->minutes * 100 + 30, 60);
    }
}
