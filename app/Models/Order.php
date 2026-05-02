<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'buyer_id',
        'discount_code_id',
        'access_code_id',
        'created_by_user_id',
        'order_number',
        'order_type',
        'status',
        'payment_method',
        'stripe_payment_intent_id',
        'square_payment_id',
        'send_to_guests',
        'draft_checkout_payload',
        'subtotal_cents',
        'discount_cents',
        'fee_cents',
        'total_cents',
        'amount_paid_cents',
        'qr_code',
        'checkin_count',
        'expires_at',
        'internal_notes',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'send_to_guests' => 'boolean',
            'draft_checkout_payload' => 'array',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'fee_cents' => 'integer',
            'total_cents' => 'integer',
            'amount_paid_cents' => 'integer',
            'checkin_count' => 'integer',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'payment_reminder_sent_at' => 'datetime',
            'payment_reminder_count' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function accessCode(): BelongsTo
    {
        return $this->belongsTo(AccessCode::class, 'access_code_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id');
    }

    /**
     * @return HasMany<Attendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class, 'order_id');
    }
}
