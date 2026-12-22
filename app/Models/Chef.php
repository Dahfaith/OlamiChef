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
        'region',
    ];

    protected $casts = [
        'specialties' => 'array',
        'cuisine_expertise' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function regionLabel(): ?string
    {
        return config('olami.regions')[$this->region] ?? null;
    }

    public function menus()
    {
        return $this->hasMany(SampleMenu::class);
    }

    public function galleryItems()
    {
        return $this->hasMany(GalleryItem::class);
    }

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
