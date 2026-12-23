<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\BookingNote;
use App\Models\Chef;
use App\Models\ContactEnquiry;
use App\Models\Dish;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Support\Audit;
use App\Support\BookingForm;
use App\Support\Csv;
use App\Support\Mailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index()
    {
        $counts = Booking::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $newBookings = Booking::where('status', 'new')->latest()->take(6)->get();
        $upcoming = Booking::where('status', 'confirmed')
            ->where('preferred_date', '>=', BookingForm::today())
            ->orderBy('preferred_date')->take(5)->get();

        $drafts = [
            'Dishes' => [Dish::where('status', '!=', 'approved')->count(), route('admin.dishes.index')],
            'Sample menus' => [SampleMenu::where('status', '!=', 'approved')->count(), route('admin.menus.index')],
            'FAQs' => [Faq::where('status', '!=', 'approved')->count(), route('admin.faqs.index')],
            'Chefs' => [Chef::where('is_published', false)->count(), route('admin.chefs.index')],
            'Gallery photos' => [GalleryItem::where('is_published', false)->count(), route('admin.gallery.index')],
            '"Who it suits" texts' => [Service::where('suits_approved', false)->whereNotNull('suits')->count(), route('admin.services.index')],
        ];

        return view('admin.dashboard', [
            'counts' => $counts,
            'total' => $counts->sum(),
            'newBookings' => $newBookings,
            'upcoming' => $upcoming,
            'unread' => ContactEnquiry::where('is_read', false)->count(),
            'drafts' => $drafts,
            'emailOn' => Mailer::canSend(),
        ]);
    }

    /**
     * The search text is kept in the admin's session, never in a URL: web
     * server error logs record full addresses (and the Referer header), and
     * a search is often a guest's name, email or phone number. Only the
     * choice filters below, which hold no personal details, go in the URL.
     */
    private const SEARCH_KEY = 'admin.bookings.q';

    private const LINK_FILTERS = ['status', 'service', 'chef', 'from', 'to', 'sort'];

    /** POST: save the search text in the session, then show the list. */
    public function searchBookings(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']], ['q.max' => 'Search for at most 120 characters.']);
        $this->rememberSearch($request, (string) ($data['q'] ?? ''));

        return redirect()->route('admin.bookings.index', $this->linkFilters($request->only(self::LINK_FILTERS)));
    }

    private function rememberSearch(Request $request, string $q): void
    {
        $q = trim($q);
        $q === '' ? $request->session()->forget(self::SEARCH_KEY) : $request->session()->put(self::SEARCH_KEY, $q);
    }

    /** Choice filters worth keeping in a link (defaults left out). */
    private function linkFilters(array $input): array
    {
        return collect($input)->only(self::LINK_FILTERS)->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v, $k) => $v !== '' && ! ($k === 'status' && $v === 'all') && ! ($k === 'sort' && $v === 'newest'))
            ->all();
    }

    /** Filters shared by the list and the CSV export. */
    private function filtered(Request $request): array
    {
        $f = [
            'q' => trim((string) $request->session()->get(self::SEARCH_KEY, '')),
            'status' => (string) $request->input('status', 'all'),
            'service' => (string) $request->input('service', ''),
            'chef' => (string) $request->input('chef', ''),
            'from' => (string) $request->input('from', ''),
            'to' => (string) $request->input('to', ''),
            'sort' => $request->input('sort') === 'event' ? 'event' : 'newest',
        ];

        $query = Booking::with(['assignedChef', 'service']);

        if (array_key_exists($f['status'], Booking::STATUSES)) {
            $query->where('status', $f['status']);
        } else {
            $f['status'] = 'all';
        }
        if (ctype_digit($f['service'])) {
            $query->where('service_id', (int) $f['service']);
        }
        if ($f['chef'] === 'none') {
            $query->whereNull('assigned_chef_id');
        } elseif (ctype_digit($f['chef'])) {
            $query->where('assigned_chef_id', (int) $f['chef']);
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$key])) {
                $query->whereDate('preferred_date', $op, $f[$key]);
            } else {
                $f[$key] = '';
            }
        }
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($f['q'])) . '%';
            $digits = preg_replace('/\D+/', '', $f['q']);
            $query->where(function (Builder $q) use ($like, $digits) {
                foreach (['reference_number', 'full_name', 'email', 'event_location', 'service_name'] as $col) {
                    $q->orWhereRaw("LOWER({$col}) LIKE ?", [$like]);
                }
                if (strlen($digits) >= 4) {
                    $q->orWhereRaw("REPLACE(REPLACE(phone_number, ' ', ''), '-', '') LIKE ?", ['%' . $digits . '%']);
                }
            });
        }

        $f['sort'] === 'event'
            ? $query->orderBy('preferred_date')->orderBy('id')
            : $query->latest()->orderByDesc('id');

        return [$query, $f];
    }

    public function bookings(Request $request)
    {
        if ($request->query->has('clear')) {
            $request->session()->forget(self::SEARCH_KEY);

            return redirect()->route('admin.bookings.index');
        }
        // An old-style link with the search in the address: keep the search,
        // drop it from the address.
        if ($request->query->has('q') || $request->query->has('search')) {
            $this->rememberSearch($request, (string) $request->query('q', $request->query('search', '')));

            return redirect()->route('admin.bookings.index', $this->linkFilters($request->query()));
        }

        [$query, $filters] = $this->filtered($request);

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
            'counts' => Booking::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'services' => Service::orderBy('display_order')->get(['id', 'title']),
            'chefs' => Chef::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportBookings(Request $request)
    {
        [$query, $filters] = $this->filtered($request);
        $withAllergies = $request->boolean('include_allergies');
        $bookings = $query->get();

        Audit::record('bookings.export', null, sprintf(
            'Exported %d booking%s to CSV (%s). Filters: %s',
            $bookings->count(), $bookings->count() === 1 ? '' : 's',
            $withAllergies ? 'allergies included' : 'allergies left out',
            collect($filters)->filter(fn ($v, $k) => $v !== '' && $v !== 'all' && ! ($k === 'sort' && $v === 'newest'))
                ->map(fn ($v, $k) => $k === 'q' ? 'search' : "{$k}={$v}")->implode(', ') ?: 'none'
        ));

        $filename = 'olami-bookings-' . now(\App\Support\Format::TIMEZONE)->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($bookings, $withAllergies) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 for Excel
            $head = ['Reference', 'Status', 'Received', 'Experience', 'Date', 'Departure date', 'Time', 'Location',
                'Guests', 'Meals needed', 'Days per week', 'Dietary preferences', 'Budget', 'Assigned chef',
                'Name', 'Email', 'Phone'];
            if ($withAllergies) {
                $head[] = 'Allergy answer';
                $head[] = 'Allergies';
            }
            fputcsv($out, Csv::row($head));

            foreach ($bookings as $b) {
                $row = [
                    $b->reference_number,
                    Booking::statusLabel($b->status),
                    \App\Support\Format::dateTime($b->created_at),
                    $b->service_name,
                    \App\Support\Format::date($b->getRawOriginal('preferred_date')),
                    $b->end_date ? \App\Support\Format::date($b->getRawOriginal('end_date')) : '',
                    $b->preferred_time,
                    $b->event_location,
                    $b->guest_count,
                    $b->meals_needed,
                    $b->days_per_week,
                    $b->dietary_requirements,
                    $b->budget_band,
                    $b->assignedChef?->name ?? 'Unassigned',
                    $b->full_name,
                    $b->email,
                    trim($b->phone_country_code . ' ' . $b->phone_number),
                ];
                if ($withAllergies) {
                    $row[] = match ($b->has_allergies) { 'no' => 'Guest said none', 'yes' => 'Yes', default => 'Not asked' };
                    $row[] = $b->allergies;
                }
                fputcsv($out, Csv::row($row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function showBooking(Booking $booking)
    {
        $booking->load(['notes', 'assignedChef', 'preferredChef', 'service']);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'chefs' => Chef::orderBy('name')->get(['id', 'name', 'is_published']),
            'emailOn' => Mailer::canSend(),
        ]);
    }

    public function updateBooking(Request $request, Booking $booking)
    {
        $admin = $request->attributes->get('adminUser');

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'assigned_chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], ['status.in' => 'Choose one of the statuses listed.']);

        $previousStatus = $booking->status;
        $previousChef = $booking->assigned_chef_id;
        $statusChanged = $previousStatus !== $validated['status'];
        $chefChanged = (int) $previousChef !== (int) ($validated['assigned_chef_id'] ?? 0);
        $note = trim((string) ($validated['note'] ?? ''));

        if (! $statusChanged && ! $chefChanged && $note === '') {
            return back()->with('success', 'Nothing to save: no changes.');
        }

        $booking->update([
            'status' => $validated['status'],
            'assigned_chef_id' => $validated['assigned_chef_id'] ?? null,
        ]);

        $parts = [];
        if ($statusChanged) {
            $parts[] = 'Status: ' . Booking::statusLabel($previousStatus) . ' to ' . Booking::statusLabel($validated['status']) . '.';
        }
        if ($chefChanged) {
            $parts[] = 'Chef: ' . ($booking->assignedChef()->value('name') ?? 'unassigned') . '.';
        }

        BookingNote::create([
            'booking_id' => $booking->id,
            'author_id' => $admin?->id,
            'author_email' => $admin?->email ?? 'admin',
            'note' => $note !== '' ? $note : implode(' ', $parts),
            'status_change_from' => $statusChanged ? $previousStatus : null,
            'status_change_to' => $statusChanged ? $validated['status'] : null,
        ]);

        Audit::record('booking.update', $booking, $booking->reference_number . ': ' . (implode(' ', $parts) ?: 'note added.'));

        $emailed = false;
        if ($statusChanged && Mailer::canSend() && $request->boolean('notify')) {
            try {
                Mail::to($booking->email)->send(new BookingStatusUpdatedMail($booking));
                $emailed = true;
            } catch (\Throwable $e) {
                // No guest details in the log: mail errors can quote the address.
                Log::warning('Status update email could not be sent.', ['booking_id' => $booking->id, 'error' => class_basename($e)]);
            }
        }

        return back()->with('success', $emailed ? 'Saved. The guest has been emailed.' : 'Saved.');
    }

    /** Remove the guest's personal details but keep the booking for counts. */
    public function anonymiseBooking(Request $request, Booking $booking)
    {
        $this->confirmReference($request, $booking, 'anonymise');

        DB::transaction(function () use ($booking) {
            $booking->forceFill([
                'full_name' => 'Anonymised guest',
                'email' => '',
                'phone_country_code' => '',
                'phone_number' => '',
                'event_location' => 'Removed',
                'cuisine_preferences' => '',
                'dietary_requirements' => '',
                'allergies' => null,
                'special_requests' => '',
                'additional_info' => '',
                'submission_token' => null,
                'anonymised_at' => now(),
            ])->save();
            // Staff notes can quote the guest: keep the status history, drop the words.
            $booking->notes()->update(['note' => 'Note removed when the booking was anonymised.']);
        });

        Audit::record('booking.anonymise', $booking, $booking->reference_number . ': guest details removed.');

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Guest details removed. The booking is kept, without them.');
    }

    public function destroyBooking(Request $request, Booking $booking)
    {
        $this->confirmReference($request, $booking, 'delete');
        $reference = $booking->reference_number;
        $id = $booking->id;
        $booking->delete(); // notes are removed with it

        Audit::record('booking.delete', null, "{$reference} (booking #{$id}) deleted.");

        return redirect()->route('admin.bookings.index')->with('success', "Booking {$reference} deleted.");
    }

    private function confirmReference(Request $request, Booking $booking, string $action): void
    {
        $request->validateWithBag($action, [
            'confirm_reference' => ['required', 'string', function ($attr, $value, $fail) use ($booking) {
                if (strtoupper(trim($value)) !== strtoupper($booking->reference_number)) {
                    $fail('Type the reference exactly as shown to confirm.');
                }
            }],
            'understood' => ['accepted'],
        ], [
            'confirm_reference.required' => 'Type the reference to confirm.',
            'understood.accepted' => 'Tick the box to confirm this can’t be undone.',
        ]);
    }
}
