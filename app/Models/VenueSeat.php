<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueSeat extends Model
{
    use HasUuids;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'venue_layout_id',
        'venue_object_id',
        'ticket_type_id',
        'seat_ref',
        'seat_number',
        'x_pos',
        'y_pos',
        'status',
        'held_until',
        'held_by_order_id',
        'is_open_space',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x_pos' => 'decimal:4',
            'y_pos' => 'decimal:4',
            'held_until' => 'datetime',
            'is_open_space' => 'boolean',
        ];
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(VenueLayout::class, 'venue_layout_id');
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class, 'ticket_type_id');
    }
}
