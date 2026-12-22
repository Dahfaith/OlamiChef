<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'declined' => 'Declined',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'reference_number',
        'full_name',
        'email',
        'phone_country_code',
        'phone_number',
        'service_id',
        'service_name',
        'preferred_date',
        'preferred_time',
        'event_location',
        'guest_count',
        'cuisine_preferences',
        'dietary_requirements',
        'special_requests',
        'preferred_chef_id',
        'additional_info',
        'assigned_chef_id',
        'status',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function preferredChef(): BelongsTo
    {
        return $this->belongsTo(Chef::class, 'preferred_chef_id');
    }

    public function assignedChef(): BelongsTo
    {
        return $this->belongsTo(Chef::class, 'assigned_chef_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(BookingNote::class)->latest();
    }
}
