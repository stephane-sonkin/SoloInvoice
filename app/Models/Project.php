<?php

declare(strict_types=1);

namespace App\Models;

use App\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Larastan cannot read the casts() method, so the enum type is declared here.
 *
 * @property ProjectStatus $status
 */
#[Fillable([
    'client_id',
    'name',
    'slug',
    'description',
    'hourly_rate',
    'status',
])]
#[RouteKey('slug')]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * A new project is active unless we say otherwise.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProjectStatus::Active->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'hourly_rate' => 'integer',
        ];
    }

    /**
     * Find the project for a URL, among the signed-in user's projects only.
     *
     * Two users can have the same slug, and someone else's project must give a
     * 404 (not a 403), so the page does not reveal that the project exists.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)
            ->where('user_id', Auth::id())
            ->first();
    }

    /**
     * Count the given user's projects per status, plus an "all" total.
     *
     * @return Collection<string, int>
     */
    public static function statusCounts(User $user): Collection
    {
        $counts = $user->projects()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->map(fn (mixed $count): int => is_numeric($count) ? (int) $count : 0);

        $statusCounts = collect(ProjectStatus::cases())
            ->mapWithKeys(fn (ProjectStatus $status): array => [
                $status->value => $counts->get($status->value, 0),
            ]);

        return $statusCounts->put('all', array_sum($statusCounts->all()));
    }

    /**
     * The hourly rate really used for this project, in cents.
     *
     * Its own rate, or the default rate of the business profile when it has none.
     * A rate of 0 is a real value (free work): only null falls back to the default.
     */
    public function effectiveHourlyRate(): ?int
    {
        return $this->hourly_rate ?? $this->user?->default_hourly_rate;
    }

    public function isArchived(): bool
    {
        return $this->status === ProjectStatus::Archived;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }
}
