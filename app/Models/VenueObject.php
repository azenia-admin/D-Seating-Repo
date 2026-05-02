<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueObject extends Model
{
    use HasUuids;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'venue_layout_id',
        'ticket_type_id',
        'object_type',
        'label',
        'section_label',
        'x_pos',
        'y_pos',
        'rotation',
        'row_seat_count',
        'row_curve',
        'row_spacing',
        'row_label_enabled',
        'row_label_format',
        'row_label_start',
        'row_label_direction',
        'row_displayed_type',
        'seat_label_enabled',
        'seat_label_format',
        'seat_label_start',
        'seat_label_direction',
        'seat_displayed_type',
        'table_shape',
        'table_chair_count',
        'table_open_spaces',
        'table_auto_radius',
        'table_width_ft',
        'table_depth_ft',
        'table_diameter_ft',
        'table_label_visible',
        'chair_label_start',
        'chair_label_direction',
        'shape_type',
        'shape_width',
        'shape_height',
        'shape_color',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x_pos' => 'decimal:4',
            'y_pos' => 'decimal:4',
            'rotation' => 'decimal:2',
            'row_seat_count' => 'integer',
            'row_curve' => 'decimal:2',
            'row_spacing' => 'decimal:2',
            'row_label_enabled' => 'boolean',
            'row_label_start' => 'integer',
            'seat_label_enabled' => 'boolean',
            'seat_label_start' => 'integer',
            'table_chair_count' => 'integer',
            'table_open_spaces' => 'integer',
            'table_auto_radius' => 'boolean',
            'table_width_ft' => 'decimal:2',
            'table_depth_ft' => 'decimal:2',
            'table_diameter_ft' => 'decimal:2',
            'table_label_visible' => 'boolean',
            'chair_label_start' => 'integer',
            'shape_width' => 'decimal:4',
            'shape_height' => 'decimal:4',
        ];
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class, 'ticket_type_id');
    }
}
