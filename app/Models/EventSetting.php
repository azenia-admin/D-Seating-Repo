<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventSetting extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'is_published',
        'is_private',
        'allow_unpaid_checkin',
        'allow_offline_payments',
        'offline_payment_methods',
        'stripe_connect_account_id',
        'stripe_connect_status',
        'square_merchant_id',
        'square_location_id',
        'square_access_token',
        'square_refresh_token',
        'square_token_expires_at',
        'active_payment_provider',
        'tax_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_private' => 'boolean',
            'allow_unpaid_checkin' => 'boolean',
            'allow_offline_payments' => 'boolean',
            'offline_payment_methods' => 'array',
            'square_token_expires_at' => 'datetime',
            'square_access_token' => 'encrypted',
            'square_refresh_token' => 'encrypted',
        ];
    }

    public function stripeConnected(): bool
    {
        $id = trim((string) ($this->stripe_connect_account_id ?? ''));

        // Connect account ids are always `acct_…`; without it, Stripe.js / PaymentIntents would not be scoped to the seller.
        return $id !== '' && str_starts_with($id, 'acct_');
    }

    public function squareConnected(): bool
    {
        return ! empty($this->square_merchant_id) && ! empty($this->square_access_token);
    }

    /**
     * Square Web Payments + Payments API need a seller location id.
     */
    public function squareCheckoutReady(): bool
    {
        return $this->squareConnected() && ! empty($this->square_location_id);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
