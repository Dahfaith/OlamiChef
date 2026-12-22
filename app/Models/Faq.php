<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['topic', 'question', 'answer', 'status', 'display_order'];

    /** Approved FAQs with an answer, plus drafts where drafts may be shown. */
    public function scopeVisible(Builder $query): Builder
    {
        return Content::drafts()
            ? $query
            : $query->where('status', 'approved')->whereNotNull('answer')->where('answer', '!=', '');
    }

    public function isDraft(): bool
    {
        return $this->status !== 'approved' || blank($this->answer);
    }
}
