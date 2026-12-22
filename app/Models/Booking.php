<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /** Statuses, in the order a booking moves through them (admin wording). */
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'quoted' => 'Quoted',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /** What guests see on the tracking page and in emails. */
    public const GUEST_STATUSES = [
        'new' => 'Received',
        'contacted' => 'In discussion',
        'quoted' => 'Quoted',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /** Statuses from before Stage 5, and what they became. */
    public const OLD_STATUSES = [
        'pending' => 'new',
        'under_review' => 'new',
        'approved' => 'confirmed',
        'declined' => 'cancelled',
    ];

    public static function statusLabel(?string $status): string
    {
        $status = self::OLD_STATUSES[$status] ?? $status;

        return self::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
    }

    public function guestStatus(): string
    {
        $status = self::OLD_STATUSES[$this->status] ?? $this->status;

        return self::GUEST_STATUSES[$status] ?? 'Received';
    }

    public function isAnonymised(): bool
    {
        return $this->anonymised_at !== null;
    }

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
        'end_date',
        'meals_needed',
        'days_per_week',
        'allergies',
        'budget_band',
        'dish_slug',
        'menu_slug',
        'privacy_consented_at',
        'submission_token',
        'holiday_length',
        'has_allergies',
        'anonymised_at',
        'status',
    ];

    protected $casts = [
        'anonymised_at' => 'datetime',
        'privacy_consented_at' => 'datetime',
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
