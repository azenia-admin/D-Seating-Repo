<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendee extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'event_id',
        'attendee_type',
        'seat_id',
        'virtual_link',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address_line1',
        'address_city',
        'address_country',
        'registration_status',
        'approved_at',
        'denied_at',
        'form_responses',
        'confirmation_sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'denied_at' => 'datetime',
            'form_responses' => 'array',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * @return HasMany<OrderLine, $this>
     */
    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'attendee_id');
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(VenueSeat::class, 'seat_id');
    }

    public function isInPerson(): bool
    {
        return (string) ($this->attendee_type ?? '') === 'in_person';
    }

    public function isVirtual(): bool
    {
        return (string) ($this->attendee_type ?? '') === 'virtual';
    }

    public function hasSeat(): bool
    {
        return $this->seat_id !== null && $this->seat_id !== '';
    }

    public function hasVirtualLink(): bool
    {
        $v = trim((string) ($this->virtual_link ?? ''));

        return $v !== '';
    }

    public function isComplete(): bool
    {
        if ($this->isVirtual()) {
            return $this->hasVirtualLink();
        }

        $line = $this->orderLines()->where('status', 'active')->with('ticketType')->orderBy('id')->first();
        $needsSeat = $line && (bool) ($line->ticketType?->seat_enabled ?? false);

        if (! $needsSeat) {
            return true;
        }

        return $this->hasSeat();
    }

    /**
     * Registration flow status for virtual attendees missing a link.
     */
    public function shouldBePendingLink(): bool
    {
        if (! $this->isVirtual()) {
            return false;
        }
        if ($this->hasVirtualLink()) {
            return false;
        }

        return ! in_array((string) ($this->registration_status ?? ''), ['cancelled', 'refunded', 'checked_in'], true);
    }
}
