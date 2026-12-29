<?php

declare(strict_types=1);

namespace App\Models;

use App\InvoiceStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Larastan cannot read the casts() method, so the cast types are declared here.
 *
 * @property InvoiceStatus $status
 * @property Carbon $issued_on
 * @property Carbon $due_on
 */
#[Fillable([
    'client_id',
    'number',
    'status',
    'issued_on',
    'due_on',
    'subtotal',
    'tax_rate',
    'tax',
    'total',
])]
#[RouteKey('number')]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * The sales tax of New Brunswick (HST), in percent.
     */
    public const int HST_RATE = 15;

    /**
     * A new invoice is a draft unless we say otherwise.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => InvoiceStatus::Draft->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issued_on' => 'date',
            'due_on' => 'date',
            'subtotal' => 'integer',
            'tax_rate' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
        ];
    }

    /**
     * Find the invoice for a URL, among the signed-in user's invoices only.
     *
     * Two users can have the same number, and someone else's invoice must give a
     * 404 (not a 403), so the page does not reveal that the invoice exists.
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
     * The tax rate of the invoices of this user, in percent.
     *
     * Without a tax number (small supplier), no tax is charged.
     */
    public static function taxRateFor(User $user): int
    {
        return filled($user->tax_number) ? self::HST_RATE : 0;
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
     * @return HasMany<InvoiceLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }
}
