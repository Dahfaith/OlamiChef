<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleMenu extends Model
{
    protected $fillable = ['slug', 'title', 'service_id', 'chef_id', 'courses', 'notes', 'status', 'display_order'];

    protected $casts = ['courses' => 'array'];

    /** Approved menus, plus drafts where drafts may be shown (never production). */
    public function scopeVisible(Builder $query): Builder
    {
        return Content::drafts() ? $query : $query->where('status', 'approved');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Chef::class);
    }

    public function isDraft(): bool
    {
        return $this->status !== 'approved';
    }
}
