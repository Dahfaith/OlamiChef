<?php

namespace App\Http\Controllers;

use App\Mail\BookingAcknowledgementMail;
use App\Mail\OwnerBookingNotificationMail;
use App\Models\Booking;
use App\Models\Chef;
use App\Models\Dish;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Support\BookingForm;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Booking enquiry, in five steps. Works without JavaScript: every step is a
 * server-rendered page that posts to book.step; answers are kept (encrypted)
 * in the server-side session until the guest presses Send.
 *
 *   GET  /book?step=N    show a step (or the first one still incomplete)
 *   POST /book/step      save a step's answers; Continue or Back
 *   POST /book           send: validate everything again, create the booking
 *   GET  /book/received  confirmation, for this session only
 *
 * Limits, per visitor IP, over 15 minutes. Only successful sends count
 * towards the send limit, so a guest fixing mistakes is never locked out;
 * failed attempts and step saves have their own, higher limits. Hitting a
 * limit keeps every answer and shows a friendly message with WhatsApp.
 */
class BookingController extends Controller
{
    public const LIMITS = [
        'sent' => 10,     // enquiries created
        'failed' => 30,   // Send pressed with answers that didn't pass the checks
        'steps' => 120,   // step saves (Continue / Back)
    ];

    public const WINDOW = 15 * 60;

    public function create(Request $request)
    {
        $draft = $this->carryOver($request, BookingForm::draft($request));
        BookingForm::saveDraft($request, $draft);
        $draft = BookingForm::prune($draft);

        $first = BookingForm::firstIncomplete($draft) ?? 5;
        $step = max(1, min(5, (int) $request->query('step', 1)));
        if ($step > $first) {
            // Don't skip ahead past a step that still needs answers (a limit
            // message, if any, comes along).
            $request->session()->reflash();
            return redirect(BookingForm::url('book', ['step' => $first]));
        }

        if ($step === 5 && empty($draft['token'])) {
            $draft['token'] = Str::random(40);
            BookingForm::saveDraft($request, $draft);
        }

        return view('book', [
            'step' => $step,
            'draft' => $draft,
            'kind' => BookingForm::kind($draft),
            'labels' => BookingForm::labels($draft),
            'services' => Service::where('is_published', true)->orderBy('display_order')->get(),
            'chefs' => Chef::where('is_published', true)->orderBy('display_order')->get(),
            'dishes' => filled($draft['dish_slug'] ?? null) ? Dish::visible()->orderBy('display_order')->get() : collect(),
            'menus' => filled($draft['menu_slug'] ?? null) ? SampleMenu::visible()->orderBy('display_order')->get() : collect(),
            'fromReview' => $request->query('from') === 'review',
            'summary' => $step === 5 ? BookingForm::summary($draft) : [],
            'limited' => session('booking_limited'),
        ]);
    }

    /** Save one step. Back keeps the answers without checking them. */
    public function saveStep(Request $request)
    {
        $step = (int) $request->input('step');
        abort_unless(in_array($step, [1, 2, 3, 4], true), 404);

        if ($request->filled('website')) {
            return $this->fakeConfirmation($request);
        }

        $before = BookingForm::draft($request);
        $draft = BookingForm::prune(array_merge($before, BookingForm::input($request, $step)));
        BookingForm::saveDraft($request, $draft); // saved even when a limit is hit

        if ($wait = $this->limited($request, 'steps')) {
            return $this->limitedResponse($step, $wait);
        }
        RateLimiter::hit($this->key($request, 'steps'), self::WINDOW);

        if ($request->input('action') === 'back') {
            return redirect(BookingForm::url('book', ['step' => max(1, $step - 1)]));
        }

        $from = $request->input('from') === 'review' ? 'review' : null;
        $validator = BookingForm::validator($step, $draft);
        if ($validator->fails()) {
            return redirect(BookingForm::url('book', array_filter(['step' => $step, 'from' => $from])))->withErrors($validator);
        }

        // Holiday: "one event or several days?" was just answered, so show
        // the date questions that go with it, still on step 2.
        if ($step === 2 && BookingForm::kind($before) === 'holiday') {
            return redirect(BookingForm::url('book', array_filter(['step' => 2, 'from' => $from])));
        }

        // Editing from Review goes back to Review once everything is complete.
        $next = $from ? (BookingForm::firstIncomplete($draft) ?? 5) : $step + 1;

        return redirect(BookingForm::url('book', ['step' => $next]));
    }

    public function store(Request $request)
    {
        if ($request->filled('website')) {
            return $this->fakeConfirmation($request);
        }

        $draft = BookingForm::draft($request);

        // A single-page form (older cached pages) posts every field at once.
        foreach ([1, 2, 3, 4] as $step) {
            $sent = array_filter(BookingForm::input($request, $step), fn ($v) => $v !== null && $v !== []);
            $draft = array_merge($draft, $sent);
        }
        $draft = BookingForm::prune($draft);

        $token = (string) $request->input('token', '');

        // Pressed Send twice: show the enquiry already made, don't make another.
        if ($token !== '' && ($existing = Booking::where('submission_token', $token)->first())) {
            return $this->confirm($request, $existing);
        }

        if ($wait = $this->limited($request, 'sent') ?: $this->limited($request, 'failed')) {
            BookingForm::saveDraft($request, $draft);

            return $this->limitedResponse(5, $wait);
        }

        foreach ([1, 2, 3, 4] as $step) {
            $validator = BookingForm::validator($step, $draft);
            if ($validator->fails()) {
                RateLimiter::hit($this->key($request, 'failed'), self::WINDOW);
                BookingForm::saveDraft($request, $draft);

                return redirect(BookingForm::url('book', ['step' => $step]))->withErrors($validator);
            }
        }

        // Only answers that apply to this experience are saved.
        $only = fn (string $field) => BookingForm::applies($field, $draft) ? ($draft[$field] ?? null) : null;
        $service = Service::where('slug', $draft['service_slug'])->first();

        try {
            $booking = Booking::create([
                'reference_number' => $this->newReference(),
                'full_name' => $draft['full_name'],
                'email' => $draft['email'],
                'phone_country_code' => $draft['phone_country_code'],
                'phone_number' => $draft['phone_number'],
                'service_id' => $service?->id,
                'service_name' => $service?->title ?? $draft['service_slug'],
                'holiday_length' => $only('holiday_length'),
                'preferred_date' => $draft['preferred_date'],
                // Existing column is required: experiences without an event time store ''.
                'preferred_time' => $only('preferred_time') ?? '',
                'end_date' => $only('end_date'),
                'event_location' => $draft['event_location'],
                'guest_count' => (int) $draft['guest_count'],
                'meals_needed' => ($m = $only('meals_needed')) ? implode(',', $m) : null,
                'days_per_week' => $only('days_per_week'),
                'cuisine_preferences' => $draft['cuisine_preferences'] ?? '',
                'dietary_requirements' => $draft['dietary_requirements'] ?? '',
                'has_allergies' => $draft['has_allergies'],
                'allergies' => $only('allergies'),
                'budget_band' => $draft['budget_band'] ?? null,
                'special_requests' => $draft['special_requests'] ?? '',
                'additional_info' => $draft['additional_info'] ?? '',
                'preferred_chef_id' => $draft['preferred_chef_id'] ?? null,
                'dish_slug' => $draft['dish_slug'] ?? null,
                'menu_slug' => $draft['menu_slug'] ?? null,
                'privacy_consented_at' => now(),
                'submission_token' => $token !== '' ? $token : null,
                'assigned_chef_id' => null,
                'status' => 'new',
            ]);
        } catch (QueryException $e) {
            // Two presses at the same moment: the unique token lets only one in.
            $existing = $token !== '' ? Booking::where('submission_token', $token)->first() : null;
            if (! $existing) {
                throw $e;
            }

            return $this->confirm($request, $existing);
        }

        RateLimiter::hit($this->key($request, 'sent'), self::WINDOW);
        $this->notify($booking);

        return $this->confirm($request, $booking);
    }

    /** The confirmation. Only this browser session can see it; nothing is in the URL. */
    public function received(Request $request)
    {
        $conf = BookingForm::received($request);
        if (! $conf) {
            return redirect(BookingForm::url('book'));
        }

        return view('book-received', ['conf' => $conf]);
    }

    /** Start again: clear the saved answers. */
    public function reset(Request $request)
    {
        BookingForm::clearDraft($request);

        return redirect(BookingForm::url('book'));
    }

    private function key(Request $request, string $bucket): string
    {
        return "booking-{$bucket}:" . sha1((string) $request->ip());
    }

    /** Seconds to wait if this bucket is full, else 0. */
    private function limited(Request $request, string $bucket): int
    {
        $key = $this->key($request, $bucket);

        return RateLimiter::tooManyAttempts($key, self::LIMITS[$bucket]) ? max(60, RateLimiter::availableIn($key)) : 0;
    }

    private function limitedResponse(int $step, int $seconds)
    {
        return redirect(BookingForm::url('book', ['step' => $step]))
            ->with('booking_limited', (int) ceil($seconds / 60));
    }

    private function confirm(Request $request, Booking $booking)
    {
        BookingForm::clearDraft($request);
        BookingForm::saveReceived($request, [
            'reference_number' => $booking->reference_number,
            'first_name' => Str::before(trim($booking->full_name), ' '),
            'summary' => BookingForm::bookingSummary($booking, contact: false),
        ]);
        $request->session()->put('track.reference', $booking->reference_number);

        return redirect(BookingForm::url('book.received'));
    }

    /** Spam (honeypot filled): look successful, save nothing. */
    private function fakeConfirmation(Request $request)
    {
        BookingForm::clearDraft($request);
        BookingForm::saveReceived($request, [
            'reference_number' => 'OCC-' . date('Y') . '-0000',
            'first_name' => '',
            'summary' => [],
        ]);

        return redirect(BookingForm::url('book.received'));
    }

    /** Carry the experience, chef, dish or menu from the link the guest followed. */
    private function carryOver(Request $request, array $draft): array
    {
        if ($slug = $request->query('service')) {
            if (Service::where('is_published', true)->where('slug', $slug)->exists()) {
                $draft['service_slug'] = $slug;
            }
        }
        if ($chef = $request->query('chef')) {
            if (Chef::where('is_published', true)->whereKey((int) $chef)->exists()) {
                $draft['preferred_chef_id'] = (string) (int) $chef;
            }
        }
        if ($dish = $request->query('dish')) {
            if (Dish::visible()->where('slug', $dish)->exists()) {
                $draft['dish_slug'] = $dish;
            }
        }
        if ($menu = $request->query('menu')) {
            if ($found = SampleMenu::visible()->where('slug', $menu)->first()) {
                $draft['menu_slug'] = $menu;
                if (empty($draft['service_slug']) && $found->service?->is_published) {
                    $draft['service_slug'] = $found->service->slug;
                }
            }
        }

        return $draft;
    }

    private function newReference(): string
    {
        do {
            $ref = 'OCC-' . date('Y') . '-' . random_int(1000, 9999) . strtoupper(bin2hex(random_bytes(1)));
        } while (Booking::where('reference_number', $ref)->exists());

        return $ref;
    }

    private function notify(Booking $booking): void
    {
        if (! \App\Support\Mailer::canSend()) {
            return; // no email provider yet: never write guest emails into the logs
        }
        try {
            Mail::to($booking->email)->send(new BookingAcknowledgementMail($booking));

            $settings = SiteSetting::getValue('notification_settings', [
                'owner_notification_email' => env('OWNER_NOTIFICATION_EMAIL', ''),
                'email_notifications_enabled' => true,
            ]);
            if (($settings['email_notifications_enabled'] ?? true) && ! empty($settings['owner_notification_email'])) {
                Mail::to($settings['owner_notification_email'])->send(new OwnerBookingNotificationMail($booking));
            }
        } catch (\Throwable $e) {
            // No guest details in the log: mail errors can quote the address.
            Log::warning('Booking email could not be sent.', ['booking_id' => $booking->id, 'error' => class_basename($e)]);
        }
    }
}
