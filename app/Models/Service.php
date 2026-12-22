<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'description',
        'highlights',
        'image_url',
        'is_published',
        'display_order',
    ];

    protected $casts = [
        'highlights' => 'array',
        'is_published' => 'boolean',
    ];
}
