<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventWebsite extends Model
{
    use HasUuids;

    protected $table = 'event_website';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'event_id',
        'theme',
        'theme_name',
        'logo_path',
        'hero_image_path',
        'card_image_path',
        'primary_color',
        'about_content',
        'visible_tabs',
        'sections_content',
        'contact_name',
        'contact_email',
        'contact_phone',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visible_tabs' => 'array',
            'sections_content' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}

