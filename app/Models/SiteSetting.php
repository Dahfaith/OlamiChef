<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value', 'is_public'];

    protected $casts = [
        'value' => 'array',
        'is_public' => 'boolean',
    ];

    public static function getValue(string $key, array $default = []): array
    {
        $record = static::where('key', $key)->first();
        return $record ? array_merge($default, $record->value ?? []) : $default;
    }
}
