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
        'consent_confirmed_at',
        'consent_confirmed_by',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'consent_confirmed_at' => 'datetime',
    ];

    /** Published only; an admin preview (?preview=1) also shows drafts. */
    public function scopeVisible(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return \App\Support\Content::previewing() ? $query : $query->where('is_published', true);
    }

    public function isDraft(): bool
    {
        return ! $this->is_published;
    }
}
