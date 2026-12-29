<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'name',
    'slug',
    'email',
    'company',
    'phone',
    'address',
    'notes',
])]
#[RouteKey('slug')]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    /**
     * Find the client for a URL, among the signed-in user's clients only.
     *
     * Two users can have the same slug, and someone else's client must give a
     * 404 (not a 403), so the page does not reveal that the client exists.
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * The time of this client that is not on an invoice yet: billable, all projects (archived too).
     *
     * It includes the entries of a project without an hourly rate, which cannot be invoiced.
     *
     * @return Builder<TimeEntry>
     */
    public function unbilledTimeEntries(): Builder
    {
        return TimeEntry::query()
            ->where('user_id', $this->user_id)
            ->whereIn('project_id', $this->projects()->pluck('id'))
            ->where('billable', true)
            ->whereNull('invoice_line_id');
    }

    /**
     * Among the given ids, the entries that can really be invoiced to this client, oldest work first.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, TimeEntry>
     */
    public function invoiceableTimeEntries(array $ids): Collection
    {
        return $this->unbilledTimeEntries()
            ->whereKey($ids)
            ->with('project.user')
            ->orderBy('worked_on')
            ->orderBy('id')
            ->get()
            // No rate on the project nor in the business profile: there is no amount to bill.
            ->filter(fn (TimeEntry $timeEntry): bool => $timeEntry->billedAmount() !== null)
            ->values();
    }
}
