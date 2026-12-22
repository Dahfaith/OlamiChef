<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Dish extends Model
{
    public const STATUSES = [
        'draft' => 'Draft – confirm with Chef Olami',
        'approved' => 'Approved',
    ];

    protected $fillable = [
        'slug',
        'name',
        'region',
        'description',
        'photo_key',
        'image_path',
        'image_alt',
        'status',
        'display_order',
    ];

    /** Approved dishes, plus drafts where drafts may be shown (never production). */
    public function scopeVisible(Builder $query): Builder
    {
        return Content::drafts() ? $query : $query->where('status', 'approved');
    }

    /**
     * Dishes for the homepage: those with a real photo first, so phone
     * visitors don't start the row on a placeholder; then display order.
     */
    public static function forHomepage(): Collection
    {
        return static::visible()
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Dish $d) => $d->hasPhoto() ? 0 : 1)
            ->values();
    }

    public function isDraft(): bool
    {
        return $this->status !== 'approved';
    }

    public function hasPhoto(): bool
    {
        return filled($this->photo_key) || filled($this->image_path);
    }

    public function regionLabel(): ?string
    {
        return config('olami.regions')[$this->region] ?? null;
    }
}
