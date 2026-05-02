<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VenueLayout extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'canvas_width_ft',
        'canvas_height_ft',
        'draft_json',
        'published_json',
        'has_unpublished_changes',
        'is_locked',
        'published_by',
        'published_at',
        'last_saved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'canvas_width_ft' => 'decimal:2',
            'canvas_height_ft' => 'decimal:2',
            'has_unpublished_changes' => 'boolean',
            'is_locked' => 'boolean',
            'published_at' => 'datetime',
            'last_saved_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(VenueSeat::class, 'venue_layout_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isLocked(): bool
    {
        return (bool) ($this->is_locked ?? false);
    }
}
