<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Session extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'track_id',
        'sponsor_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'room',
        'capacity',
        'session_type',
        'status',
        'is_bookmarkable',
        'requires_rsvp',
        'thumbnail_path',
        'attachments',
        'sort_order',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_bookmarkable' => 'boolean',
        'requires_rsvp' => 'boolean',
        'attachments' => 'array',
        'capacity' => 'integer',
        'sort_order' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function speakers(): BelongsToMany
    {
        return $this->belongsToMany(Speaker::class, 'session_speakers')
            ->withPivot(['role', 'sort_order'])
            ->orderByPivot('sort_order');
    }
}

