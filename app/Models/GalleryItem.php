<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $table = 'gallery';

    public const CATEGORIES = [
        'culinary_presentations' => 'Culinary Presentations',
        'food_photography' => 'Food Photography',
        'private_dining_setups' => 'Private Dining Setups',
        'chefs_at_work' => 'Chefs at Work',
        'luxury_dining_environments' => 'Luxury Dining Environments',
        'events_and_celebrations' => 'Events & Celebrations',
    ];

    protected $fillable = [
        'title',
        'caption',
        'category',
        'image_url',
        'alt_text',
        'is_featured',
        'is_published',
        'display_order',
        'chef_id',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];
}
