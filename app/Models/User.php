<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'email_verified_at',
        'password',
        'timezone',
        'is_active',
        'square_access_token',
        'square_refresh_token',
        'square_merchant_id',
        'square_location_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'square_access_token',
        'square_refresh_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Display name for UI (not a database column).
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim(implode(' ', array_filter([$this->first_name, $this->last_name]))),
        );
    }

    /**
     * @return HasMany<EventTeamMember, $this>
     */
    public function eventTeamMemberships(): HasMany
    {
        return $this->hasMany(EventTeamMember::class, 'user_id');
    }
}
