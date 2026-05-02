<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    use HasUuids;

    public const TYPE_ORDER_CONFIRMATION = 'order_confirmation';

    public const TYPE_PAYMENT_REMINDER = 'payment_reminder';

    /**
     * Stored as payment_received because the original MySQL ENUM on email_templates.type
     * does not include a dedicated attendee value; this row holds the per-attendee ticket email.
     */
    public const TYPE_ATTENDEE_TICKET = 'payment_received';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_ORDER_CONFIRMATION,
        self::TYPE_PAYMENT_REMINDER,
        self::TYPE_ATTENDEE_TICKET,
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'type',
        'subject',
        'body_html',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class, 'template_id');
    }

    public function isUsable(): bool
    {
        return $this->is_active && trim(strip_tags($this->body_html)) !== '';
    }
}
