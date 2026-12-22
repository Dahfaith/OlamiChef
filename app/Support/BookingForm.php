<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Chef;
use App\Models\Dish;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The step-by-step booking enquiry: steps, the questions each kind of
 * experience asks, validation and the review summary.
 *
 * Where answers live between steps: in the guest's server-side session
 * (the `sessions` table of the app database; nothing in browser storage or
 * URLs, only the usual session cookie). The answers are encrypted inside
 * that row with the app key, and expire DRAFT_MINUTES after the last save
 * even if the session lives on. They are cleared as soon as the enquiry is
 * sent, or when the guest presses "Clear my answers".
 */
class BookingForm
{
    public const SESSION = 'booking.draft';

    public const RECEIVED = 'booking.received';

    /** Abandoned answers are dropped after this long without a save. */
    public const DRAFT_MINUTES = 120;

    public const STEPS = [
        1 => 'Experience',
        2 => 'Date and place',
        3 => 'Guests and food',
        4 => 'Your details',
        5 => 'Review and send',
    ];

    /** Fields each step owns. */
    public const FIELDS = [
        1 => ['service_slug', 'preferred_chef_id', 'dish_slug', 'menu_slug'],
        2 => ['holiday_length', 'preferred_date', 'preferred_time', 'end_date', 'event_location'],
        3 => ['guest_count', 'meals_needed', 'days_per_week', 'dietary_requirements', 'has_allergies', 'allergies', 'cuisine_preferences', 'budget_band', 'additional_info', 'special_requests'],
        4 => ['full_name', 'email', 'phone_country_code', 'phone_number', 'privacy_consent'],
    ];

    /** Fields that apply only to some kinds of experience. */
    public const KIND_FIELDS = [
        'preferred_time' => ['event'],
        'end_date' => ['residency'],
        'meals_needed' => ['residency'],
        'days_per_week' => ['placement'],
    ];

    /** Answers to "Does anyone have an allergy?" */
    public const ALLERGY_ANSWERS = ['no' => 'No', 'yes' => 'Yes'];

    public const MEALS = ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner'];

    /** Holiday culinary experiences: one event, or several days like a villa stay. */
    public const HOLIDAY_LENGTHS = ['one' => 'One event', 'several' => 'Several days'];

    public const CODES = [
        '+27' => 'ZA (+27)', '+44' => 'UK (+44)', '+1' => 'US/CA (+1)', '+971' => 'UAE (+971)',
        '+33' => 'FR (+33)', '+49' => 'DE (+49)', '+61' => 'AU (+61)', '+234' => 'NG (+234)',
    ];

    /** The experience's own kind from config: event | residency | placement | holiday. */
    public static function baseKind(?string $serviceSlug): string
    {
        return config('olami.booking_kinds')[$serviceSlug] ?? 'event';
    }

    /**
     * The questions to ask: event | residency | placement, or "holiday"
     * while a holiday experience has not yet said one event or several days.
     */
    public static function kind(array $data): string
    {
        $base = self::baseKind($data['service_slug'] ?? null);
        if ($base !== 'holiday') {
            return $base;
        }

        return match ($data['holiday_length'] ?? null) {
            'one' => 'event',
            'several' => 'residency',
            default => 'holiday',
        };
    }

    /** Does this question apply to these answers (experience, holiday length)? */
    public static function applies(string $field, array $data): bool
    {
        if ($field === 'holiday_length') {
            return self::baseKind($data['service_slug'] ?? null) === 'holiday';
        }
        // Details are asked for only after a "Yes".
        if ($field === 'allergies') {
            return ($data['has_allergies'] ?? null) === 'yes';
        }

        return ! isset(self::KIND_FIELDS[$field]) || in_array(self::kind($data), self::KIND_FIELDS[$field], true);
    }

    /**
     * Drop answers that no longer apply, e.g. after the experience changes,
     * so a private chef placement never keeps an old event time.
     */
    public static function prune(array $data): array
    {
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $field) {
                if (array_key_exists($field, $data) && ! self::applies($field, $data)) {
                    unset($data[$field]);
                }
            }
        }

        return $data;
    }

    /** "What are we celebrating?" only where it suits the experience. */
    public static function occasionLabel(?string $serviceSlug): string
    {
        return in_array($serviceSlug, config('olami.celebrating_experiences', []), true)
            ? 'What are we celebrating?'
            : 'Tell us what you need';
    }

    /** The page title: a stay, a placement, or an evening. */
    public static function title(array $data): string
    {
        return match (self::kind($data)) {
            'residency' => 'Plan your stay',
            'placement' => 'Request a private chef',
            default => 'Plan an evening',
        };
    }

    /** Step names, worded for the kind of experience. */
    public static function stepName(int $step, array $data): string
    {
        if ($step === 3 && self::kind($data) === 'placement') {
            return 'Household and food';
        }

        return self::STEPS[$step];
    }

    /** Field labels, worded for the kind of experience. */
    public static function labels(array $data): array
    {
        $kind = self::kind($data);

        return [
            'service_slug' => 'Experience',
            'preferred_chef_id' => 'Preferred chef',
            'dish_slug' => 'Dish you liked',
            'menu_slug' => 'Sample menu',
            'holiday_length' => 'One event or several days',
            'preferred_date' => match ($kind) {
                'residency' => 'Arrival date',
                'placement' => 'Start date',
                default => 'Date',
            },
            'preferred_time' => 'Time',
            'end_date' => 'Departure date',
            'event_location' => match ($kind) {
                'residency' => 'Villa or area',
                'placement' => 'Where the household is',
                default => 'Where',
            },
            'guest_count' => match ($kind) {
                'residency' => 'Guests staying',
                'placement' => 'Household size',
                default => 'Number of guests',
            },
            'meals_needed' => 'Meals needed',
            'days_per_week' => 'Days per week',
            'dietary_requirements' => 'Dietary preferences',
            'has_allergies' => 'Does anyone have an allergy?',
            'allergies' => 'Allergy details',
            'cuisine_preferences' => 'Cuisine you’d like',
            'budget_band' => 'Budget',
            'additional_info' => self::occasionLabel($data['service_slug'] ?? null),
            'special_requests' => 'Anything else we should know',
            'full_name' => 'Full name',
            'email' => 'Email',
            'phone_country_code' => 'Country code',
            'phone_number' => 'Phone number',
            'privacy_consent' => 'Consent',
        ];
    }

    /** Budget bands written in admin (Settings), approved or not. None are invented. */
    public static function savedBudgetBands(): array
    {
        $bands = SiteSetting::getValue('booking_settings', [])['budget_bands'] ?? [];

        return array_values(array_filter(array_map('trim', (array) $bands), 'strlen'));
    }

    public static function budgetBandsApproved(): bool
    {
        return (bool) (SiteSetting::getValue('booking_settings', [])['budget_bands_approved'] ?? false);
    }

    /** The bands guests may choose: approved ones, or drafts in draft view and admin preview. */
    public static function budgetBands(): array
    {
        return self::budgetBandsApproved() || Content::drafts() ? self::savedBudgetBands() : [];
    }

    /**
     * The budget question shows once real bands are approved; before that,
     * only in draft view (local and admin preview), never to visitors.
     */
    public static function showBudget(): bool
    {
        return self::budgetBands() !== [] || Content::drafts();
    }

    /** Today in South Africa (Africa/Johannesburg), whatever the server's clock zone. */
    public static function today(): string
    {
        return now(Format::TIMEZONE)->toDateString();
    }

    public static function rules(int $step, array $data): array
    {
        $kind = self::kind($data);
        $today = self::today();

        // A holiday experience first says one event or several days; the
        // date questions follow from that answer.
        if ($step === 2 && $kind === 'holiday') {
            return ['holiday_length' => ['required', Rule::in(array_keys(self::HOLIDAY_LENGTHS))]];
        }

        $rules = match ($step) {
            1 => [
                'service_slug' => ['required', 'string', Rule::in(Service::where('is_published', true)->pluck('slug'))],
                'preferred_chef_id' => ['nullable', 'integer', Rule::in(Chef::where('is_published', true)->pluck('id'))],
                'dish_slug' => ['nullable', 'string', Rule::in(Dish::visible()->pluck('slug'))],
                'menu_slug' => ['nullable', 'string', Rule::in(SampleMenu::visible()->pluck('slug'))],
            ],
            2 => [
                'holiday_length' => ['required', Rule::in(array_keys(self::HOLIDAY_LENGTHS))],
                'preferred_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today],
                'preferred_time' => ['required', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today, 'after_or_equal:preferred_date'],
                'event_location' => ['required', 'string', 'min:3', 'max:250'],
            ],
            3 => [
                'guest_count' => ['required', 'integer', 'min:1', 'max:' . ($kind === 'placement' ? 50 : 2000)],
                'meals_needed' => ['required', 'array', 'min:1'],
                'meals_needed.*' => [Rule::in(array_keys(self::MEALS))],
                'days_per_week' => ['required', 'integer', 'min:1', 'max:7'],
                'dietary_requirements' => ['nullable', 'string', 'max:500'],
                'has_allergies' => ['required', Rule::in(array_keys(self::ALLERGY_ANSWERS))],
                'allergies' => ['required', 'string', 'max:500'],
                'cuisine_preferences' => ['nullable', 'string', 'max:500'],
                'budget_band' => self::budgetBands() === []
                    ? ['prohibited']
                    : ['nullable', 'string', Rule::in(self::budgetBands())],
                'additional_info' => ['nullable', 'string', 'max:2000'],
                'special_requests' => ['nullable', 'string', 'max:1500'],
            ],
            4 => [
                'full_name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'email', 'max:160'],
                'phone_country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
                'phone_number' => ['required', 'string', 'min:6', 'max:25', 'regex:/^[0-9 ()\-]+$/'],
                'privacy_consent' => ['accepted'],
            ],
            default => [],
        };

        // Questions that don't apply to this experience are not asked.
        return array_filter(
            $rules,
            fn ($_, $field) => self::applies(explode('.', $field)[0], $data),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public static function messages(): array
    {
        return [
            'service_slug.required' => 'Choose an experience.',
            'service_slug.in' => 'Choose one of the experiences listed.',
            'holiday_length.required' => 'Choose one event or several days.',
            'holiday_length.in' => 'Choose one event or several days.',
            'preferred_date.required' => 'Choose a date.',
            'preferred_date.date_format' => 'Enter the date as day, month and year.',
            'preferred_date.after_or_equal' => 'Choose today or a date in the future.',
            'preferred_time.required' => 'Choose a time.',
            'preferred_time.regex' => 'Enter the time as hours and minutes, for example 19:30.',
            'end_date.required' => 'Choose a departure date.',
            'end_date.date_format' => 'Enter the date as day, month and year.',
            'end_date.after_or_equal' => 'The departure date must be on or after the arrival date.',
            'event_location.required' => 'Tell us where.',
            'event_location.min' => 'Tell us a little more about where, for example the suburb and city.',
            'guest_count.required' => 'Enter a number.',
            'guest_count.integer' => 'Enter a whole number.',
            'guest_count.min' => 'Enter at least 1.',
            'meals_needed.required' => 'Choose at least one meal.',
            'meals_needed.min' => 'Choose at least one meal.',
            'days_per_week.required' => 'Choose how many days a week.',
            'has_allergies.required' => 'Choose No or Yes.',
            'has_allergies.in' => 'Choose No or Yes.',
            'allergies.required' => 'List each allergy and how severe it is.',
            'budget_band.in' => 'Choose one of the budgets listed.',
            'full_name.required' => 'Enter your name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter an email address like name@example.com.',
            'phone_country_code.required' => 'Choose a country code.',
            'phone_country_code.regex' => 'Choose a country code.',
            'phone_number.required' => 'Enter your phone number.',
            'phone_number.min' => 'Enter your full phone number.',
            'phone_number.regex' => 'Use numbers only, for example 82 000 0000.',
            'privacy_consent.accepted' => 'Tick the box to agree, so we can use your details to reply.',
        ];
    }

    public static function validator(int $step, array $data): \Illuminate\Validation\Validator
    {
        $attributes = array_map(fn ($l) => mb_strtolower($l), self::labels($data));

        return Validator::make($data, self::rules($step, $data), self::messages(), $attributes);
    }

    /** The first step (1-4) with a missing or invalid answer, or null. */
    public static function firstIncomplete(array $data): ?int
    {
        foreach ([1, 2, 3, 4] as $step) {
            if (self::validator($step, $data)->fails()) {
                return $step;
            }
        }

        return null;
    }

    /** Draft answers from a request: only this step's fields, trimmed. */
    public static function input(Request $request, int $step): array
    {
        $out = [];
        foreach (self::FIELDS[$step] ?? [] as $field) {
            $value = $request->input($field);
            if ($field === 'meals_needed') {
                $value = array_values(array_filter((array) $value, 'is_string'));
            } elseif ($field === 'privacy_consent') {
                $value = $request->boolean($field) ? '1' : null;
            } elseif (is_string($value) || is_int($value) || is_float($value)) {
                $value = trim((string) $value);
                $value = $value === '' ? null : $value;
            } elseif (! is_null($value)) {
                $value = null; // arrays where a single value is expected
            }
            $out[$field] = $value;
        }

        return $out;
    }

    /* Saved answers --------------------------------------------------- */

    /** The guest's saved answers, or [] if none, unreadable or expired. */
    public static function draft(Request $request): array
    {
        return self::read($request, self::SESSION);
    }

    public static function saveDraft(Request $request, array $data): void
    {
        self::write($request, self::SESSION, self::prune($data));
    }

    public static function clearDraft(Request $request): void
    {
        $request->session()->forget(self::SESSION);
    }

    public static function received(Request $request): array
    {
        return self::read($request, self::RECEIVED);
    }

    public static function saveReceived(Request $request, array $data): void
    {
        self::write($request, self::RECEIVED, $data);
    }

    private static function read(Request $request, string $key): array
    {
        $stored = $request->session()->get($key);
        if (! is_array($stored) || ! isset($stored['at'], $stored['data'])) {
            return [];
        }
        if ($stored['at'] < now()->subMinutes(self::DRAFT_MINUTES)->getTimestamp()) {
            $request->session()->forget($key);

            return [];
        }
        try {
            return (array) json_decode(Crypt::decryptString($stored['data']), true);
        } catch (DecryptException) {
            $request->session()->forget($key);

            return [];
        }
    }

    private static function write(Request $request, string $key, array $data): void
    {
        $request->session()->put($key, [
            'at' => now()->getTimestamp(),
            'data' => Crypt::encryptString(json_encode($data)),
        ]);
    }

    /* Summaries -------------------------------------------------------- */

    /**
     * Rows for the review step, the confirmation and (without contact
     * details) the tracking page. Grouped by step.
     *
     * @return array<int, array<int, array{0: string, 1: string}>>
     */
    public static function summary(array $data, bool $contact = true, array $skip = []): array
    {
        $slug = $data['service_slug'] ?? null;
        $labels = self::labels($data);
        $service = $slug ? Service::where('slug', $slug)->first() : null;

        $rows = [1 => [], 2 => [], 3 => [], 4 => []];
        $add = function (int $step, string $field, ?string $value) use (&$rows, $labels, $data, $skip) {
            if (! in_array($field, $skip, true) && self::applies($field, $data) && filled($value)) {
                $rows[$step][] = [$labels[$field], $value];
            }
        };

        $add(1, 'service_slug', $data['service_name'] ?? $service?->title ?? $slug);
        if (! empty($data['preferred_chef_id'])) {
            $add(1, 'preferred_chef_id', Chef::find($data['preferred_chef_id'])?->name);
        }
        if (! empty($data['dish_slug'])) {
            $add(1, 'dish_slug', Dish::where('slug', $data['dish_slug'])->value('name'));
        }
        if (! empty($data['menu_slug'])) {
            $add(1, 'menu_slug', SampleMenu::where('slug', $data['menu_slug'])->value('title'));
        }

        $add(2, 'holiday_length', self::HOLIDAY_LENGTHS[$data['holiday_length'] ?? ''] ?? null);
        $add(2, 'preferred_date', Format::eventDate($data['preferred_date'] ?? null));
        $add(2, 'end_date', Format::eventDate($data['end_date'] ?? null));
        $add(2, 'preferred_time', Format::eventTime($data['preferred_time'] ?? null));
        if ($contact) {
            $add(2, 'event_location', $data['event_location'] ?? null);
        }

        $add(3, 'guest_count', isset($data['guest_count']) ? (string) $data['guest_count'] : null);
        $meals = is_array($data['meals_needed'] ?? null) ? $data['meals_needed'] : array_filter(explode(',', (string) ($data['meals_needed'] ?? '')));
        $add(3, 'meals_needed', implode(', ', array_map(fn ($m) => self::MEALS[$m] ?? $m, $meals)));
        $add(3, 'days_per_week', isset($data['days_per_week']) ? (string) $data['days_per_week'] : null);
        if ($contact) {
            $add(3, 'dietary_requirements', $data['dietary_requirements'] ?? null);
            if (! in_array('allergies', $skip, true)) {
                // "None" after a No; older bookings were not asked the yes/no question.
                $allergy = ($data['has_allergies'] ?? null) === 'no' ? 'None' : ($data['allergies'] ?? null);
                if (filled($allergy)) {
                    $rows[3][] = ['Allergies', $allergy];
                }
            }
            foreach (['cuisine_preferences', 'budget_band', 'additional_info', 'special_requests'] as $field) {
                $add(3, $field, $data[$field] ?? null);
            }
            $add(4, 'full_name', $data['full_name'] ?? null);
            $add(4, 'email', $data['email'] ?? null);
            $add(4, 'phone_number', trim(($data['phone_country_code'] ?? '') . ' ' . ($data['phone_number'] ?? '')));
        }

        return array_filter($rows);
    }

    /** The same rows for a saved booking (tracking page, admin, emails). */
    public static function bookingSummary(Booking $booking, bool $contact = true, array $skip = []): array
    {
        $data = $booking->only([
            'service_name', 'preferred_chef_id', 'dish_slug', 'menu_slug', 'holiday_length', 'preferred_date', 'end_date',
            'preferred_time', 'event_location', 'guest_count', 'meals_needed', 'days_per_week',
            'dietary_requirements', 'has_allergies', 'allergies', 'cuisine_preferences', 'budget_band', 'additional_info',
            'special_requests', 'full_name', 'email', 'phone_country_code', 'phone_number',
        ]);
        $data['service_slug'] = $booking->service?->slug;
        $data['preferred_date'] = $booking->getRawOriginal('preferred_date');
        $data['end_date'] = $booking->getRawOriginal('end_date');
        // Holiday bookings made before the question existed: tell from the answers.
        if (self::baseKind($data['service_slug']) === 'holiday' && empty($data['holiday_length'])) {
            $data['holiday_length'] = $data['end_date'] ? 'several' : 'one';
        }

        return self::summary($data, $contact, $skip);
    }

    /** Keep the ?as=live review view through the steps (local only). */
    public static function url(string $route, array $params = []): string
    {
        if (request()->query('as') === 'live') {
            $params['as'] = 'live';
        }

        return route($route, $params);
    }
}
