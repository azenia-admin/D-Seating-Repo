<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public $timestamps = true;

    public static function value(string $key, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return $default;
            }

            $value = static::query()->where('key', $key)->value('value');

            return is_string($value) && $value !== '' ? $value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value ?: null],
        );
    }
}
