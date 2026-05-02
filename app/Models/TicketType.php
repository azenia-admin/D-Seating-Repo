<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price_cents',
        'seat_enabled',
        'quantity_total',
        'quantity_sold',
        'quantity_held',
        'sales_start_at',
        'sales_end_at',
        'min_per_order',
        'max_per_order',
        'visibility',
        'fee_percent',
        'fee_type',
        'requires_approval',
        'sort_order',
        'is_active',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'seat_enabled' => 'boolean',
            'quantity_total' => 'integer',
            'quantity_sold' => 'integer',
            'quantity_held' => 'integer',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
            'min_per_order' => 'integer',
            'max_per_order' => 'integer',
            'fee_percent' => 'decimal:2',
            'requires_approval' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getPriceAttribute(): string
    {
        return number_format($this->price_cents / 100, 2);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Platform-wide ticket types (`event_id` null) plus types owned by the given event.
     *
     * @param  Builder<TicketType>  $query
     * @return Builder<TicketType>
     */
    public function scopeForEvent(Builder $query, string $eventId): Builder
    {
        return $query->where(function (Builder $q) use ($eventId): void {
            $q->whereNull('event_id')
                ->orWhere('event_id', $eventId);
        });
    }

    public function isGeneric(): bool
    {
        return $this->event_id === null;
    }

    public function venueSeats(): HasMany
    {
        return $this->hasMany(VenueSeat::class, 'ticket_type_id');
    }

    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'ticket_type_id');
    }

    /**
     * Label for organizer pickers (access codes, display links, discounts) so hidden / inactive types are obvious.
     */
    public function organizerSelectionLabel(): string
    {
        $name = (string) ($this->name ?? '');
        $bits = [];
        $vis = (string) ($this->visibility ?? 'public');
        if ($vis !== 'public') {
            $bits[] = match ($vis) {
                'hidden' => __('Hidden'),
                'invite_only' => __('Invite only'),
                default => $vis,
            };
        }
        if (! (bool) $this->is_active) {
            $bits[] = __('Inactive');
        }

        if ($bits === []) {
            return $name;
        }

        return $name.' ('.implode(' · ', $bits).')';
    }

    /**
     * Whether this ticket type can be purchased at the given instant.
     *
     * @param  bool  $requirePublicVisibility  When true (default), only `visibility === public` is purchasable on the public site. Organiser tools that must allow hidden/invite-only types should pass false.
     */
    public function isPurchasableAt(?CarbonInterface $at = null, bool $requirePublicVisibility = true): bool
    {
        $at ??= now();

        if (! $this->is_active) {
            return false;
        }

        if ($requirePublicVisibility) {
            $visibility = (string) ($this->visibility ?? 'public');
            if ($visibility !== 'public') {
                return false;
            }
        }

        if ($this->sales_start_at && $at->lt($this->sales_start_at)) {
            return false;
        }

        if ($this->sales_end_at && $at->gt($this->sales_end_at)) {
            return false;
        }

        return true;
    }

    /**
     * Short buyer-facing explanation when {@see isPurchasableAt()} is false; null if purchasable.
     *
     * @param  bool  $requirePublicVisibility  Matches {@see isPurchasableAt()}'s second argument.
     */
    public function buyerFacingSalesBlockReason(
        ?CarbonInterface $at = null,
        ?string $eventTimezone = null,
        bool $requirePublicVisibility = true,
    ): ?string {
        if ($this->isPurchasableAt($at, $requirePublicVisibility)) {
            return null;
        }

        $at ??= now();
        $tz = $eventTimezone ?? config('app.timezone');

        if (! $this->is_active) {
            return __('This ticket is not on sale.');
        }

        $visibility = (string) ($this->visibility ?? 'public');
        if ($requirePublicVisibility && $visibility !== 'public') {
            return $visibility === 'hidden'
                ? __('This ticket is not available for public purchase.')
                : __('This ticket is only available with an invitation.');
        }

        if ($this->sales_start_at && $at->lt($this->sales_start_at)) {
            return __('Sales open :when.', [
                'when' => $this->sales_start_at->timezone($tz)->format('M j, Y g:i A T'),
            ]);
        }

        if ($this->sales_end_at && $at->gt($this->sales_end_at)) {
            return __('Sales ended :when.', [
                'when' => $this->sales_end_at->timezone($tz)->format('M j, Y g:i A T'),
            ]);
        }

        return __('This ticket is not on sale.');
    }
}
