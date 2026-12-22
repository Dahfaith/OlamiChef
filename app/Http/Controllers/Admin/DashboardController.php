<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\BookingNote;
use App\Models\Chef;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCount = Booking::count();
        $pendingCount = Booking::whereIn('status', ['pending', 'under_review'])->count();
        $approvedCount = Booking::where('status', 'approved')->count();
        $declinedCount = Booking::where('status', 'declined')->count();
        $recentBookings = Booking::latest()->take(8)->get();

        return view('admin.dashboard', compact(
            'totalCount',
            'pendingCount',
            'approvedCount',
            'declinedCount',
            'recentBookings'
        ));
    }

    public function bookings(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = Booking::with(['assignedChef', 'preferredChef'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('event_location', 'like', "%{$search}%")
                    ->orWhere('service_name', 'like', "%{$search}%");
            });
        }

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.bookings.index', compact('bookings', 'status', 'search'));
    }

    public function exportBookings(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = Booking::with(['assignedChef'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('event_location', 'like', "%{$search}%")
                    ->orWhere('service_name', 'like', "%{$search}%");
            });
        }

        $bookings = $query->get();
        $filename = 'olami-bookings-' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Reference',
                'Client Name',
                'Email',
                'Phone',
                'Service',
                'Preferred Date',
                'Preferred Time',
                'Location',
                'Guests',
                'Status',
                'Assigned Chef',
                'Submitted At',
                'Departure Date',
                'Meals Needed',
                'Days Per Week',
                'Dietary Preferences',
                'Allergies',
                'Budget',
            ]);
            foreach ($bookings as $b) {
                fputcsv($handle, [
                    $b->reference_number,
                    $b->full_name,
                    $b->email,
                    $b->phone_country_code . ' ' . $b->phone_number,
                    $b->service_name,
                    $b->preferred_date,
                    $b->preferred_time,
                    $b->event_location,
                    $b->guest_count,
                    Booking::STATUSES[$b->status] ?? $b->status,
                    $b->assignedChef?->name ?? 'Unassigned',
                    $b->created_at?->toDateTimeString(),
                    $b->end_date,
                    $b->meals_needed,
                    $b->days_per_week,
                    $b->dietary_requirements,
                    $b->allergies,
                    $b->budget_band,
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function showBooking(Booking $booking)
    {
        $booking->load(['notes', 'assignedChef', 'preferredChef']);
        $chefs = Chef::orderBy('name')->get();
        return view('admin.bookings.show', compact('booking', 'chefs'));
    }

    public function updateBooking(Request $request, Booking $booking)
    {
        $admin = $request->attributes->get('adminUser');

        $validated = $request->validate([
            'status' => ['required', 'in:pending,under_review,approved,declined,completed,cancelled'],
            'assigned_chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousStatus = $booking->status;
        $statusChanged = $previousStatus !== $validated['status'];

        $booking->update([
            'status' => $validated['status'],
            'assigned_chef_id' => $validated['assigned_chef_id'] ?? null,
        ]);

        if (!empty($validated['note']) || $statusChanged) {
            BookingNote::create([
                'booking_id' => $booking->id,
                'author_id' => $admin->id,
                'author_email' => $admin->email,
                'note' => $validated['note'] ?: "Status updated from {$previousStatus} to {$validated['status']}",
                'status_change_from' => $statusChanged ? $previousStatus : null,
                'status_change_to' => $statusChanged ? $validated['status'] : null,
            ]);
        }

        if ($statusChanged && \App\Support\Mailer::canSend()) {
            try {
                Mail::to($booking->email)->send(new BookingStatusUpdatedMail($booking));
            } catch (\Throwable $e) {
                // No guest details in the log: mail errors can quote the address.
                Log::warning('Status update email could not be sent.', ['booking_id' => $booking->id, 'error' => class_basename($e)]);
            }
        }

        return back()->with('success', 'Booking updated successfully.');
    }
}
