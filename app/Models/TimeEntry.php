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
}
