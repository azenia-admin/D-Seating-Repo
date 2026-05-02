<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTeamMember extends Model
{
    use HasUuids;

    public const ROLE_STAFF = 'staff';

    public const ROLE_EVENT_ADMIN = 'event_admin';

    public static function normalizeInviteEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * @var list<string>
     */
    public const ROLES = [
        self::ROLE_STAFF,
        self::ROLE_EVENT_ADMIN,
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'user_id',
        'role',
        'event_role_id',
        'invited_by',
        'invite_email',
        'invite_first_name',
        'invite_last_name',
        'invite_phone',
        'invite_title',
        'invite_note',
        'invite_token',
        'invite_sent_at',
        'accepted_at',
        'revoked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invite_sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * @return BelongsTo<EventRole, $this>
     */
    public function eventRole(): BelongsTo
    {
        return $this->belongsTo(EventRole::class, 'event_role_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function invitedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Active accepted membership (may be unusable if user was deleted — check user_id).
     */
    public function isActiveMember(): bool
    {
        return $this->accepted_at !== null
            && $this->revoked_at === null
            && $this->user_id !== null;
    }

    public function isPendingInvite(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending($query)
    {
        return $query->whereNull('accepted_at')->whereNull('revoked_at');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAccepted($query)
    {
        return $query->whereNotNull('accepted_at')->whereNull('revoked_at');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActiveForUser($query, string $userId)
    {
        return $query
            ->where('user_id', $userId)
            ->whereNotNull('accepted_at')
            ->whereNull('revoked_at');
    }
}
