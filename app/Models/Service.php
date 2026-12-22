<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Model;

/** An experience (private dining, villa residencies, ...). */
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
        'suits',
        'suits_approved',
    ];

    protected $casts = [
        'highlights' => 'array',
        'is_published' => 'boolean',
        'suits_approved' => 'boolean',
    ];

    /** "Who it suits": approved copy, or draft copy where drafts may show. */
    public function suitsText(): ?string
    {
        if (blank($this->suits)) {
            return null;
        }

        return $this->suits_approved || Content::drafts() ? $this->suits : null;
    }

    public function suitsIsDraft(): bool
    {
        return filled($this->suits) && ! $this->suits_approved;
    }

    /** Library photo for this experience (config/olami.php), when no photo is uploaded. */
    public function photoKey(): ?string
    {
        return filled($this->image_url) ? null : (config('olami.experience_photos')[$this->slug] ?? null);
    }
}
