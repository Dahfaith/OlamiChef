<?php

namespace App\Http\Controllers;

use App\Mail\BookingAcknowledgementMail;
use App\Mail\OwnerBookingNotificationMail;
use App\Models\Booking;
use App\Models\Chef;
use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $services = Service::where('is_published', true)->orderBy('display_order')->get();
        $chefs = Chef::where('is_published', true)->orderBy('display_order')->get();
        $selectedServiceSlug = $request->query('service');
        $selectedChefId = $request->query('chef');

        return view('book', compact('services', 'chefs', 'selectedServiceSlug', 'selectedChefId'));
    }

    public function store(Request $request)
    {
        if ($request->filled('website')) {
            return redirect()->route('book')->with('booking_confirmed', [
                'reference_number' => 'OCC-' . date('Y') . '-0000',
            ]);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone_country_code' => ['required', 'string', 'min:2', 'max:8'],
            'phone_number' => ['required', 'string', 'min:6', 'max:25'],
            'service_slug' => ['required', 'string'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'preferred_time' => ['required', 'string', 'max:20'],
            'event_location' => ['required', 'string', 'min:3', 'max:250'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:2000'],
            'cuisine_preferences' => ['nullable', 'string', 'max:500'],
            'dietary_requirements' => ['nullable', 'string', 'max:500'],
            'special_requests' => ['nullable', 'string', 'max:1500'],
            'preferred_chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
            'additional_info' => ['nullable', 'string', 'max:2000'],
        ]);

        $service = Service::where('slug', $validated['service_slug'])->first();
        $referenceNumber = 'OCC-' . date('Y') . '-' . random_int(1000, 9999) . strtoupper(substr(bin2hex(random_bytes(1)), 0, 2));

        $booking = Booking::create([
            'reference_number' => $referenceNumber,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone_country_code' => $validated['phone_country_code'],
            'phone_number' => $validated['phone_number'],
            'service_id' => $service?->id,
            'service_name' => $service?->title ?? $validated['service_slug'],
            'preferred_date' => $validated['preferred_date'],
            'preferred_time' => $validated['preferred_time'],
            'event_location' => $validated['event_location'],
            'guest_count' => $validated['guest_count'],
            'cuisine_preferences' => $validated['cuisine_preferences'] ?? '',
            'dietary_requirements' => $validated['dietary_requirements'] ?? '',
            'special_requests' => $validated['special_requests'] ?? '',
            'preferred_chef_id' => $validated['preferred_chef_id'] ?? null,
            'additional_info' => $validated['additional_info'] ?? '',
            'assigned_chef_id' => null,
            'status' => 'pending',
        ]);

        try {
            Mail::to($booking->email)->send(new BookingAcknowledgementMail($booking));

            $notifSettings = SiteSetting::getValue('notification_settings', [
                'owner_notification_email' => env('OWNER_NOTIFICATION_EMAIL', ''),
                'email_notifications_enabled' => true,
            ]);

            if (($notifSettings['email_notifications_enabled'] ?? true) && !empty($notifSettings['owner_notification_email'])) {
                Mail::to($notifSettings['owner_notification_email'])->send(new OwnerBookingNotificationMail($booking));
            }
        } catch (\Throwable $e) {
            Log::warning('Booking email dispatch failed: ' . $e->getMessage());
        }

        return redirect()->route('book')->with('booking_confirmed', $booking->only([
            'reference_number',
            'full_name',
            'email',
            'service_name',
            'preferred_date',
            'preferred_time',
            'event_location',
            'guest_count',
        ]));
    }
}
