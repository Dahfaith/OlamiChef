<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Chef;
use App\Models\Dish;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Support\BookingForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Stage 4: step-by-step booking. Every test drives it as a no-JavaScript browser would. */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function asProduction(): void
    {
        $this->app['env'] = 'production';
    }

    private function date(int $days): string
    {
        return now('Africa/Johannesburg')->addDays($days)->format('Y-m-d');
    }

    private function step(int $step, array $answers, string $action = 'next', array $extra = [])
    {
        // Step 3 always asks "Does anyone have an allergy?": answer it from the details given.
        if ($step === 3 && $action === 'next' && ! array_key_exists('has_allergies', $answers)) {
            $answers['has_allergies'] = filled($answers['allergies'] ?? null) ? 'yes' : 'no';
        }

        return $this->post('/book/step', array_merge(['step' => $step, 'action' => $action], $answers, $extra));
    }

    private function asAdmin(): static
    {
        return $this->actingAs(\App\Models\User::firstOrFail());
    }

    private function details(): array
    {
        return ['full_name' => 'Ada Guest', 'email' => 'ada@example.com', 'phone_country_code' => '+27', 'phone_number' => '82 123 4567', 'privacy_consent' => '1'];
    }

    /** Walk steps 1-4 and return the review page. */
    private function walk(string $service, array $two, array $three)
    {
        $this->step(1, ['service_slug' => $service])->assertRedirect(route('book', ['step' => 2]));
        $this->step(2, $two)->assertRedirect(route('book', ['step' => 3]));
        $this->step(3, $three)->assertRedirect(route('book', ['step' => 4]));
        $this->step(4, $this->details())->assertRedirect(route('book', ['step' => 5]));

        return $this->get('/book?step=5')->assertOk();
    }

    private function token(): string
    {
        return $this->draft()['token'];
    }

    /** The saved answers, as the server keeps them (encrypted in the session). */
    private function draft(): array
    {
        $stored = session(BookingForm::SESSION);

        return $stored ? json_decode(Crypt::decryptString($stored['data']), true) : [];
    }

    private function setDraft(array $draft, ?int $at = null): void
    {
        session()->put(BookingForm::SESSION, ['at' => $at ?? time(), 'data' => Crypt::encryptString(json_encode($draft))]);
    }

    private function eventToReview(string $service = 'private-dining'): void
    {
        $this->walk($service,
            ['preferred_date' => $this->date(9), 'preferred_time' => '18:00', 'event_location' => 'Durban'],
            ['guest_count' => '10']
        );
    }

    public function test_private_dining_runs_through_all_five_steps(): void
    {
        $review = $this->walk('private-dining',
            ['preferred_date' => $this->date(14), 'preferred_time' => '19:30', 'event_location' => 'Constantia, Cape Town'],
            ['guest_count' => '8', 'dietary_requirements' => 'Halal', 'allergies' => 'Tree nuts (severe)', 'additional_info' => 'A 40th birthday']
        );
        $review->assertSee('Review and send')
            ->assertSee(now('Africa/Johannesburg')->addDays(14)->format('d/m/Y'))
            ->assertSee('19:30')->assertSee('Tree nuts (severe)')->assertSee('What are we celebrating?', false)
            ->assertSee(e(route('book', ['step' => 2, 'from' => 'review'])), false);

        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book.received'));

        $booking = Booking::sole();
        $this->assertMatchesRegularExpression('/^OCC-\d{4}-\d{4}[0-9A-F]{2}$/', $booking->reference_number);
        $this->assertSame('Private dining', $booking->service_name);
        $this->assertSame('19:30', $booking->preferred_time);
        $this->assertSame('Halal', $booking->dietary_requirements);
        $this->assertSame('Tree nuts (severe)', $booking->allergies);
        $this->assertSame('new', $booking->status);
        $this->assertNotNull($booking->privacy_consented_at);
        $this->assertNull(session(BookingForm::SESSION), 'answers are cleared once sent');

        $page = $this->get('/book/received')->assertOk()->assertSee($booking->reference_number)->getContent();
        $this->assertDoesNotMatchRegularExpression('/check your (e-?mail|inbox)|email has been sent/i', $page);
        $this->assertStringNotContainsString('Tree nuts', $page, 'no allergy details on the confirmation');
    }

    public function test_villa_residency_asks_arrival_departure_and_meals_and_no_time(): void
    {
        $this->step(1, ['service_slug' => 'luxury-villa-stays']);
        $this->get('/book?step=2')->assertSee('Arrival date')->assertSee('Departure date')->assertDontSee('name="preferred_time"', false);

        $this->step(2, ['preferred_date' => $this->date(30), 'end_date' => $this->date(20), 'event_location' => 'Camps Bay'])
            ->assertSessionHasErrors(['end_date' => 'The departure date must be on or after the arrival date.']);
        $this->step(2, ['preferred_date' => $this->date(30), 'end_date' => $this->date(37), 'event_location' => 'Camps Bay'])
            ->assertRedirect(route('book', ['step' => 3]));

        $this->get('/book?step=3')->assertSee('Guests staying')->assertSee('Meals needed')->assertSee('Tell us what you need', false);
        $this->step(3, ['guest_count' => '6'])->assertSessionHasErrors('meals_needed');
        $this->step(3, ['guest_count' => '6', 'meals_needed' => ['breakfast', 'dinner']])->assertRedirect(route('book', ['step' => 4]));
        $this->step(4, $this->details());
        $this->get('/book?step=5')->assertSee('Breakfast, Dinner');
        $this->post('/book', ['token' => $this->token()]);

        $booking = Booking::sole();
        $this->assertSame($this->date(37), substr((string) $booking->end_date, 0, 10));
        $this->assertSame('breakfast,dinner', $booking->meals_needed);
        $this->assertSame('', $booking->preferred_time);
        $this->assertNull($booking->days_per_week);
    }

    public function test_private_chef_placement_asks_start_date_household_and_days_per_week(): void
    {
        $this->step(1, ['service_slug' => 'private-chef-services']);
        $this->get('/book?step=2')->assertSee('Start date')->assertDontSee('name="preferred_time"', false)->assertDontSee('Departure date');
        // A time sent anyway is ignored: no event time for a placement.
        $this->step(2, ['preferred_date' => $this->date(21), 'preferred_time' => '08:00', 'event_location' => 'Sandton']);
        $this->get('/book?step=3')->assertSee('Household size')->assertSee('Days per week')->assertDontSee('Meals needed');
        $this->step(3, ['guest_count' => '4'])->assertSessionHasErrors(['days_per_week' => 'Choose how many days a week.']);
        $this->step(3, ['guest_count' => '4', 'days_per_week' => '5']);
        $this->step(4, $this->details());
        $this->get('/book?step=5')->assertSee('Household size')->assertDontSee('08:00');
        $this->post('/book', ['token' => $this->token()]);

        $booking = Booking::sole();
        $this->assertSame(5, (int) $booking->days_per_week);
        $this->assertSame('', $booking->preferred_time);
        $this->assertSame(4, (int) $booking->guest_count);
    }

    public function test_errors_show_beside_the_field_and_the_first_one_gets_focus(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, [])->assertRedirect(route('book', ['step' => 2]));

        $html = $this->get('/book?step=2')->assertOk()->getContent();
        $this->assertStringContainsString('3 answers need a look.', $html);
        $this->assertMatchesRegularExpression('/id="field-preferred_date"[^>]*aria-invalid="true"[^>]*aria-describedby="field-preferred_date-error"[^>]*autofocus/s', $html);
        $this->assertStringContainsString('<p id="field-preferred_date-error" class="field-error">Choose a date.</p>', $html);
        $this->assertStringContainsString('<p id="field-preferred_time-error" class="field-error">Choose a time.</p>', $html);
        $this->assertSame(1, preg_match_all('/\sautofocus/', $html), 'only the first error gets focus');
    }

    public function test_dates_in_the_past_are_refused_using_south_african_time(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['preferred_date' => now('Africa/Johannesburg')->subDay()->format('Y-m-d'), 'preferred_time' => '19:00', 'event_location' => 'Durban'])
            ->assertSessionHasErrors(['preferred_date' => 'Choose today or a date in the future.']);
        $this->get('/book?step=2')->assertSee('min="' . now('Africa/Johannesburg')->format('Y-m-d') . '"', false);
    }

    public function test_back_keeps_answers_without_checking_them_and_review_edits_return_to_review(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['event_location' => 'Franschhoek'], 'back')->assertRedirect(route('book', ['step' => 1]))->assertSessionHasNoErrors();
        $this->get('/book?step=2')->assertSee('value="Franschhoek"', false);

        $this->walk('private-dining',
            ['preferred_date' => $this->date(9), 'preferred_time' => '18:00', 'event_location' => 'Franschhoek'],
            ['guest_count' => '10']
        );
        $this->get('/book?step=3&from=review')->assertSee('name="from" value="review"', false)->assertSee('Save and review');
        $this->step(3, ['guest_count' => '12'], 'next', ['from' => 'review'])->assertRedirect(route('book', ['step' => 5]));
        $this->get('/book?step=5')->assertSee('12');
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->get('/book?step=4')->assertRedirect(route('book', ['step' => 1]));
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->get('/book?step=5')->assertRedirect(route('book', ['step' => 2]));
    }

    public function test_time_and_guest_numbers_are_not_prefilled(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->assertMatchesRegularExpression('/<input type="time" value=""/', $this->get('/book?step=2')->getContent());
        $this->step(2, ['preferred_date' => $this->date(5), 'preferred_time' => '19:00', 'event_location' => 'Durban']);
        $this->assertMatchesRegularExpression('/<input type="number" value=""/', $this->get('/book?step=3')->getContent());
    }

    public function test_everything_is_validated_again_when_sent(): void
    {
        $this->walk('private-dining',
            ['preferred_date' => $this->date(9), 'preferred_time' => '18:00', 'event_location' => 'Durban'],
            ['guest_count' => '10']
        );
        // Answers changed behind the form's back are caught on Send.
        $this->setDraft(array_merge($this->draft(), ['guest_count' => '0', 'privacy_consent' => null]));
        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book', ['step' => 3]))->assertSessionHasErrors('guest_count');
        $this->assertSame(0, Booking::count());

        $this->post('/book', ['token' => 'x', 'service_slug' => 'not-an-experience'])->assertSessionHasErrors('service_slug');
        $this->assertSame(0, Booking::count());
    }

    public function test_pressing_send_twice_makes_one_booking(): void
    {
        $this->walk('celebrations-and-special-occasions',
            ['preferred_date' => $this->date(9), 'preferred_time' => '18:00', 'event_location' => 'Durban'],
            ['guest_count' => '10']
        );
        $token = $this->token();
        $draft = $this->draft();

        $this->post('/book', ['token' => $token])->assertRedirect(route('book.received'));
        $ref = Booking::sole()->reference_number;

        // The second press arrives with the same answers and token.
        $this->setDraft($draft);
        $this->post('/book', ['token' => $token])->assertRedirect(route('book.received'));
        $this->assertSame(1, Booking::count());
        $this->get('/book/received')->assertSee($ref);
    }

    public function test_spam_honeypot_saves_nothing(): void
    {
        $this->step(1, ['service_slug' => 'private-dining', 'website' => 'http://spam.example'])->assertRedirect(route('book.received'));
        $this->post('/book', ['website' => 'x', 'service_slug' => 'private-dining'])->assertRedirect(route('book.received'));
        $this->assertSame(0, Booking::count());
    }

    public function test_only_successful_sends_count_towards_the_send_limit(): void
    {
        // Twenty failed attempts (more than the 10-send limit): never locked out.
        for ($i = 0; $i < 20; $i++) {
            $this->post('/book', ['token' => 'x'])->assertRedirect(route('book', ['step' => 1]));
        }
        $this->eventToReview();
        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book.received'));
        $this->assertSame(1, Booking::count());
    }

    public function test_hitting_the_send_limit_keeps_answers_and_offers_whatsapp(): void
    {
        SiteSetting::updateOrCreate(['key' => 'contact_info'], ['value' => ['whatsapp_number' => '+27 82 000 0000']]);
        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit('booking-sent:' . sha1('127.0.0.1'), 900);
        }
        $this->eventToReview();
        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book', ['step' => 5]));
        $this->assertSame(0, Booking::count());
        $this->assertSame('Durban', $this->draft()['event_location'], 'answers kept');

        $this->get('/book?step=5')->assertOk()
            ->assertSee('Please wait a little before trying again.')
            ->assertSee('Your answers are saved')
            ->assertSee('https://wa.me/27820000000', false)
            ->assertSee('Durban');
    }

    public function test_failed_attempts_have_their_own_higher_limit(): void
    {
        $this->assertSame(['sent' => 10, 'failed' => 30, 'steps' => 120], \App\Http\Controllers\BookingController::LIMITS);
        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit('booking-failed:' . sha1('127.0.0.1'), 900);
        }
        $this->eventToReview();
        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book', ['step' => 5]));
        $this->assertSame(0, Booking::count());
        $this->assertContains('throttle:20,15', Route::getRoutes()->getByName('track.lookup')->gatherMiddleware());
    }

    public function test_step_limit_keeps_the_answers_just_typed(): void
    {
        for ($i = 0; $i < 120; $i++) {
            RateLimiter::hit('booking-steps:' . sha1('127.0.0.1'), 900);
        }
        $this->step(1, ['service_slug' => 'bespoke-catering'])->assertRedirect(route('book', ['step' => 1]));
        $this->assertSame('bespoke-catering', $this->draft()['service_slug']);
        $this->get('/book')->assertSee('Please wait a little before trying again.');
    }

    public function test_answers_are_encrypted_on_the_server_cleared_after_sending_and_expire(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['preferred_date' => $this->date(5), 'preferred_time' => '19:00', 'event_location' => 'Secret Street 1']);
        $raw = json_encode(session(BookingForm::SESSION));
        $this->assertStringNotContainsString('Secret Street', $raw, 'stored encrypted');
        $this->assertSame('Secret Street 1', $this->draft()['event_location']);

        // Abandoned: older than the draft lifetime, so it is dropped.
        $this->setDraft($this->draft(), now()->subMinutes(BookingForm::DRAFT_MINUTES + 1)->getTimestamp());
        $this->get('/book?step=3')->assertRedirect(route('book', ['step' => 1]));
        $this->assertArrayNotHasKey('event_location', $this->draft());
    }

    public function test_changing_the_experience_removes_answers_that_no_longer_apply(): void
    {
        $this->walk('private-dining',
            ['preferred_date' => $this->date(9), 'preferred_time' => '18:00', 'event_location' => 'Durban'],
            ['guest_count' => '10']
        );
        $this->assertSame('18:00', $this->draft()['preferred_time']);

        $this->step(1, ['service_slug' => 'private-chef-services'], 'next', ['from' => 'review']);
        $this->assertArrayNotHasKey('preferred_time', $this->draft(), 'no event time on a placement');
        $this->step(3, ['guest_count' => '3', 'days_per_week' => '4'], 'next', ['from' => 'review']);
        $this->get('/book?step=5')->assertDontSee('18:00');
        $this->post('/book', ['token' => $this->token()]);
        $this->assertSame('', Booking::sole()->preferred_time);

        // And back the other way: a residency's departure date and meals go.
        $this->setDraft(['service_slug' => 'luxury-villa-stays', 'end_date' => $this->date(9), 'meals_needed' => ['dinner']]);
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->assertArrayNotHasKey('end_date', $this->draft());
        $this->assertArrayNotHasKey('meals_needed', $this->draft());
    }

    public function test_holiday_asks_one_event_or_several_days_first(): void
    {
        $this->step(1, ['service_slug' => 'holiday-culinary-experiences']);
        $html = $this->get('/book?step=2')->assertSee('Is this for one event or several days?')->getContent();
        $this->assertStringNotContainsString('name="preferred_date"', $html, 'date questions wait for the answer');

        $this->step(2, [])->assertSessionHasErrors(['holiday_length' => 'Choose one event or several days.']);
        $this->step(2, ['holiday_length' => 'one'])->assertRedirect(route('book', ['step' => 2]));
        $this->get('/book?step=2')->assertSee('name="preferred_time"', false)->assertDontSee('Departure date');

        // Several days: the villa questions instead, and the event time goes.
        $this->step(2, ['holiday_length' => 'several', 'preferred_date' => $this->date(10), 'preferred_time' => '19:00', 'event_location' => 'Plett'])
            ->assertSessionHasErrors('end_date');
        $this->assertArrayNotHasKey('preferred_time', $this->draft());
        $this->get('/book?step=2')->assertSee('Arrival date')->assertSee('Departure date')->assertDontSee('name="preferred_time"', false);
        $this->step(2, ['holiday_length' => 'several', 'preferred_date' => $this->date(10), 'end_date' => $this->date(14), 'event_location' => 'Plett']);
        $this->get('/book?step=3')->assertSee('Guests staying')->assertSee('Meals needed');
        $this->step(3, ['guest_count' => '9', 'meals_needed' => ['lunch']]);
        $this->step(4, $this->details());
        $this->get('/book?step=5')->assertSee('Several days')->assertSee('Lunch');
        $this->post('/book', ['token' => $this->token()]);

        $booking = Booking::sole();
        $this->assertSame('several', $booking->holiday_length);
        $this->assertSame('lunch', $booking->meals_needed);
        $this->assertSame('', $booking->preferred_time);
    }

    public function test_today_is_johannesburg_time_and_departure_cannot_be_before_arrival(): void
    {
        // 23:30 UTC on 31 Dec is already 1 Jan in Johannesburg.
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:30:00', 'UTC'));
        $this->step(1, ['service_slug' => 'luxury-villa-stays']);
        $this->step(2, ['preferred_date' => '2026-12-31', 'end_date' => '2027-01-05', 'event_location' => 'Camps Bay'])
            ->assertSessionHasErrors(['preferred_date' => 'Choose today or a date in the future.']);
        $this->step(2, ['preferred_date' => '2027-01-01', 'end_date' => '2026-12-31', 'event_location' => 'Camps Bay'])
            ->assertSessionHasErrors('end_date');
        $this->step(2, ['preferred_date' => '2027-01-03', 'end_date' => '2027-01-02', 'event_location' => 'Camps Bay'])
            ->assertSessionHasErrors(['end_date' => 'The departure date must be on or after the arrival date.']);
        $this->step(2, ['preferred_date' => '2027-01-01', 'end_date' => '2027-01-01', 'event_location' => 'Camps Bay'])
            ->assertSessionHasNoErrors();
        $this->get('/book?step=2')->assertSee('min="2027-01-01"', false);
        Carbon::setTestNow();
    }

    public function test_allergies_stand_out_on_the_admin_booking_page(): void
    {
        $booking = Booking::create([
            'reference_number' => 'OCC-2026-4444DD', 'full_name' => 'C', 'email' => 'c@example.com',
            'phone_country_code' => '+27', 'phone_number' => '820000000', 'service_name' => 'Private dining',
            'preferred_date' => '2027-02-01', 'preferred_time' => '19:00', 'event_location' => 'X', 'guest_count' => 4,
            'dietary_requirements' => 'Vegetarian', 'allergies' => 'Sesame (anaphylaxis)', 'cuisine_preferences' => '',
            'special_requests' => '', 'additional_info' => '', 'status' => 'pending', 'privacy_consented_at' => now(),
        ]);
        $this->asAdmin();
        $html = $this->get(route('admin.bookings.show', $booking))->assertOk()->getContent();

        $box = str($html)->after('id="allergy-title"')->before('</div>')->value();
        $this->assertStringContainsString('Sesame (anaphylaxis)', $box);
        $this->assertStringNotContainsString('Vegetarian', $box, 'dietary preferences shown separately');
        $this->assertSame(1, substr_count($html, 'Sesame (anaphylaxis)'), 'listed once, in the allergy box');
        $this->assertStringContainsString('Vegetarian', $html);
    }

    public function test_chosen_experience_chef_dish_and_menu_carry_over_and_can_be_changed(): void
    {
        $chef = Chef::create(['slug' => 'c', 'name' => 'Chef Carry', 'title' => 'Chef', 'bio' => 'Bio.', 'is_published' => true]);
        $dish = Dish::visible()->firstOrFail();
        $menu = SampleMenu::create(['slug' => 'karoo-table', 'title' => 'Karoo table', 'status' => 'approved',
            'service_id' => Service::where('slug', 'private-dining')->value('id')]);

        $html = $this->get("/book?chef={$chef->id}&dish={$dish->slug}&menu={$menu->slug}")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="private-dining"\s+class="[^"]*"\s+checked/', $html, 'menu brings its experience');
        $this->assertStringContainsString('<option value="' . $chef->id . '" selected>', $html);
        $this->assertStringContainsString('<option value="' . $dish->slug . '" selected>', $html);
        $this->assertStringContainsString('<option value="karoo-table" selected>', $html);

        // The guest changes their mind: another experience, no dish.
        $this->step(1, ['service_slug' => 'bespoke-catering', 'preferred_chef_id' => (string) $chef->id, 'dish_slug' => '', 'menu_slug' => 'karoo-table']);
        $this->assertSame('bespoke-catering', $this->draft()['service_slug']);
        $this->assertNull($this->draft()['dish_slug']);

        // Unknown values in a link are ignored.
        $this->get('/book?service=nope&chef=99999')->assertOk();
        $this->assertSame('bespoke-catering', $this->draft()['service_slug']);
    }

    public function test_budget_is_hidden_in_production_until_bands_are_set_in_admin(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['preferred_date' => $this->date(5), 'preferred_time' => '19:00', 'event_location' => 'Durban']);
        $this->get('/book?step=3')->assertSee('Budget')->assertSee('[PLACEHOLDER] Band 1'); // draft view only

        $this->asProduction();
        $this->get('/book?step=3')->assertDontSee('name="budget_band"', false)->assertDontSee('PLACEHOLDER');

        // Saved but still a draft: guests don't see it.
        SiteSetting::create(['key' => 'booking_settings', 'is_public' => false, 'value' => ['budget_bands' => ['Band from the owner']]]);
        $this->get('/book?step=3')->assertDontSee('name="budget_band"', false)->assertDontSee('Band from the owner');

        SiteSetting::where('key', 'booking_settings')->firstOrFail()->update(['value' => ['budget_bands' => ['Band from the owner'], 'budget_bands_approved' => true]]);
        $this->get('/book?step=3')->assertSee('name="budget_band"', false)->assertSee('Band from the owner')->assertSee('Prefer not to say');
        // Simulated production checks CSRF tokens even in tests; this test is about the budget rules.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->step(3, ['guest_count' => '4', 'budget_band' => 'R1 million'])->assertSessionHasErrors('budget_band');
        $this->step(3, ['guest_count' => '4', 'budget_band' => 'Band from the owner'])->assertSessionHasNoErrors();
        $this->step(3, ['guest_count' => '4'])->assertSessionHasNoErrors(); // optional
    }

    public function test_admin_can_set_budget_bands(): void
    {
        $this->asAdmin();
        $this->post('/admin/settings/booking', ['budget_bands' => "Under band A\n\nBand B\nBand B"])->assertRedirect();
        $this->assertSame(['Under band A', 'Band B'], BookingForm::budgetBands());
    }

    public function test_consent_is_required_and_links_to_the_privacy_notice(): void
    {
        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['preferred_date' => $this->date(5), 'preferred_time' => '19:00', 'event_location' => 'Durban']);
        $this->step(3, ['guest_count' => '4']);
        $this->get('/book?step=4')->assertSee('name="privacy_consent"', false)->assertSee(route('privacy'), false);

        $this->step(4, array_merge($this->details(), ['privacy_consent' => null]))
            ->assertSessionHasErrors(['privacy_consent' => 'Tick the box to agree, so we can use your details to reply.']);
    }

    public function test_no_personal_details_in_urls_or_logs(): void
    {
        config(['mail.default' => 'smtp']); // a provider is connected, but delivery fails
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Could not deliver to ada@example.com'));
        Log::spy();

        $this->step(1, ['service_slug' => 'private-dining']);
        $this->step(2, ['preferred_date' => $this->date(5), 'preferred_time' => '19:00', 'event_location' => 'Durban']);
        $this->step(3, ['guest_count' => '4']);
        $redirect = $this->step(4, $this->details())->headers->get('Location');
        $this->get('/book?step=5');
        $done = $this->post('/book', ['token' => $this->token()])->headers->get('Location');

        foreach ([$redirect, $done] as $url) {
            $this->assertStringNotContainsString('ada', strtolower($url));
            $this->assertStringNotContainsString('OCC-', $url);
        }
        $this->assertStringNotContainsString('reference_number', $this->get('/book/received')->getContent());

        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) {
            return ! str_contains($message . json_encode($context), 'ada@example.com');
        });
        $this->assertSame(1, Booking::count(), 'a mail failure never loses the booking');
    }

    public function test_no_guest_email_goes_to_the_logs_while_no_provider_is_connected(): void
    {
        config(['mail.default' => 'log']); // Laravel's default when MAIL_MAILER is not set
        Mail::spy();
        $this->eventToReview();
        $this->post('/book', ['token' => $this->token()])->assertRedirect(route('book.received'));
        Mail::shouldNotHaveReceived('to');

        $booking = Booking::sole();
        $this->actingAs(\App\Models\User::firstOrFail());
        $this->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'note' => ''])->assertRedirect();
        Mail::shouldNotHaveReceived('to');
    }

    public function test_the_track_form_posts_and_needs_the_matching_email(): void
    {
        $booking = Booking::create([
            'reference_number' => 'OCC-2026-2222BB', 'full_name' => 'B', 'email' => 'b@example.com',
            'phone_country_code' => '+27', 'phone_number' => '820000000', 'service_name' => 'Villa residencies',
            'service_id' => Service::where('slug', 'luxury-villa-stays')->value('id'),
            'preferred_date' => '2027-02-01', 'end_date' => '2027-02-08', 'preferred_time' => '', 'event_location' => '12 Secret Lane',
            'guest_count' => 6, 'meals_needed' => 'dinner', 'allergies' => 'Shellfish', 'cuisine_preferences' => '',
            'dietary_requirements' => '', 'special_requests' => '', 'additional_info' => '', 'status' => 'pending',
        ]);

        $this->assertStringContainsString('method="POST"', str($this->get('/track')->getContent())->after('<main')->value());

        $this->post('/track', ['reference_number' => 'OCC-2026-2222BB', 'email' => 'someone@else.com'])
            ->assertOk()->assertSee('We couldn’t find that enquiry', false)->assertDontSee('Villa residencies');
        // A reference on its own, or a guessed one, shows nothing.
        $this->get('/track?reference_number=OCC-2026-2222BB')->assertDontSee('Villa residencies');

        $this->post('/track', ['reference_number' => 'occ-2026-2222bb', 'email' => 'B@example.com'])
            ->assertOk()->assertSee('Villa residencies')->assertSee('01/02/2027')->assertSee('08/02/2027')->assertSee('Dinner')
            ->assertDontSee('12 Secret Lane')->assertDontSee('Shellfish')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_existing_bookings_still_display(): void
    {
        // A booking made before Stage 4: none of the new answers.
        $booking = Booking::create([
            'reference_number' => 'OCC-2025-3333CC', 'full_name' => 'Old', 'email' => 'old@example.com',
            'phone_country_code' => '+27', 'phone_number' => '820000000', 'service_name' => 'Private Dining',
            'preferred_date' => '2026-12-31', 'preferred_time' => 'Evening', 'event_location' => 'X',
            'guest_count' => 4, 'cuisine_preferences' => '', 'dietary_requirements' => 'Vegan', 'special_requests' => '',
            'additional_info' => '', 'status' => 'approved',
        ]);
        $this->post('/track', ['reference_number' => 'OCC-2025-3333CC', 'email' => 'old@example.com'])
            ->assertOk()->assertSee('Private Dining')->assertSee('31/12/2026')->assertSee('Evening');

        $this->asAdmin();
        $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee('Vegan')->assertSee('Evening');
    }

    public function test_whatsapp_is_a_page_link_on_the_form_pages_and_floats_elsewhere(): void
    {
        SiteSetting::updateOrCreate(['key' => 'contact_info'], ['value' => ['whatsapp_number' => '+27 82 000 0000']]);

        foreach (['/book', '/contact', '/track'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('data-whatsapp ', $html . ' ', "no floating button on {$url}");
            $this->assertStringNotContainsString("data-whatsapp\n", $html);
            $this->assertStringContainsString('https://wa.me/27820000000', $html, "page link on {$url}");
        }

        $this->post('/book', ['website' => 'x']);
        $received = $this->get('/book/received')->getContent();
        $this->assertStringContainsString('data-whatsapp-link', $received);
        $this->assertStringNotContainsString("data-whatsapp\n", $received);

        $this->assertStringContainsString("data-whatsapp\n", $this->get('/about')->getContent());
    }

    public function test_occasion_question_suits_the_experience(): void
    {
        $this->get('/experiences/private-dining')->assertSee('What are we celebrating?');
        $this->get('/experiences/celebrations-and-special-occasions')->assertSee('What are we celebrating?');
        $this->get('/experiences/luxury-villa-stays')->assertSee('Tell us what you need')->assertDontSee('What are we celebrating?');
        $this->get('/experiences/private-chef-services')->assertSee('Tell us what you need')->assertDontSee('What are we celebrating?');
        $this->get('/about')->assertSee('Tell us what you need');
    }

    public function test_experience_wording_fixes(): void
    {
        $this->assertSame('Intimate multi-course culinary experiences', Service::where('slug', 'private-dining')->value('subtitle'));
        foreach (Service::all() as $s) {
            $words = array_slice(explode(' ', $s->subtitle), 1);
            $this->assertSame([], array_filter($words, fn ($w) => preg_match('/^[A-Z][a-z]/', $w)), "{$s->slug} subtitle in sentence case");
        }
        $villa = Service::where('slug', 'luxury-villa-stays')->first();
        $this->assertContains('Menus planned around your dietary needs', $villa->highlights);
        $this->assertNotContains('Seamless accommodation for all dietary preferences', $villa->highlights);

        $list = $this->get('/experiences')->getContent();
        $this->assertDoesNotMatchRegularExpression('/>\s*0[1-8]\s*</', $list, 'no 01-08 numbers');
    }

    public function test_migration_rewords_only_untouched_text(): void
    {
        $migration = require database_path('migrations/2026_12_22_000003_stage4_booking_steps.php');

        Service::where('slug', 'bespoke-catering')->update(['subtitle' => 'An admin edit']);
        $migration->down();
        $this->assertSame('Intimate Multi-Course Culinary Experiences', Service::where('slug', 'private-dining')->value('subtitle'));
        $this->assertSame('An admin edit', Service::where('slug', 'bespoke-catering')->value('subtitle'));

        $migration->up();
        $this->assertSame('Intimate multi-course culinary experiences', Service::where('slug', 'private-dining')->value('subtitle'));
        $this->assertSame('An admin edit', Service::where('slug', 'bespoke-catering')->value('subtitle'));
    }
}
