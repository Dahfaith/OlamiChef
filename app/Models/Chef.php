<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chef extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'title',
        'bio',
        'specialties',
        'experience_years',
        'cuisine_expertise',
        'background',
        'photo_url',
        'is_featured',
        'is_published',
        'display_order',
    ];

    protected $casts = [
        'specialties' => 'array',
        'cuisine_expertise' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];
}
